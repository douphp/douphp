/**
 * 相册文件上传与删除，兼容会员与评论接口。
 *
 * 需登录：先 authStore.ensureLogin()（未登录自动跳登录页），登录后再执行。
 * wx.uploadFile 返回字符串，需手动解析信封。
 */

import { http, ApiError, currentAuthSession, runErrorInterceptors, staleSessionError } from './http.js'
import { route } from '../utils/route.js'
import { authStore } from '../stores/auth.js'
import { douMsg } from '../utils/ui.js'

interface FileboxDataset {
  type?: string
  module: string
  item_id?: string | number
  folder?: string
  draft_token?: string
}

interface GalleryPage {
  data: Record<string, any>
  setData(data: Record<string, unknown>): void
}

interface GalleryImage {
  number: string
  file: string
}

interface GalleryResponse {
  img_list?: GalleryImage[]
  html_file_list?: GalleryImage[]
}

const GALLERY_LIMIT = 3

function updateGalleryList(page: GalleryPage, data: GalleryResponse, isComment: boolean): void {
  const list = data && (isComment ? data.html_file_list : data.img_list)
  if (!Array.isArray(list)) {
    throw new Error(page.data.lang?.request_failed || '请求失败，请重试')
  }
  page.setData({ img_list: list })
}

async function runGalleryAction(page: GalleryPage, action: () => Promise<void>): Promise<void> {
  if (!page.data.galleryReady || page.data.galleryBusy || page.data.gallerySubmitting || page.data.readonly) {
    return
  }

  page.setData({ galleryBusy: true })
  try {
    if (await authStore.ensureLogin()) {
      await action()
    }
  } catch (error) {
    douMsg(error instanceof Error && error.message ? error.message : page.data.lang?.request_failed || '请求失败，请重试')
  } finally {
    page.setData({ galleryBusy: false })
  }
}

/** 按相册剩余名额选图，逐张上传并回显服务端返回的列表。 */
export function filebox(page: GalleryPage, event: WechatMiniprogram.TouchEvent): Promise<void> {
  const dataset = event.currentTarget.dataset as FileboxDataset

  return runGalleryAction(page, async () => {
    const currentCount = Array.isArray(page.data.img_list) ? page.data.img_list.length : 0
    const remaining = GALLERY_LIMIT - currentCount
    if (remaining <= 0) {
      douMsg(page.data.lang?.file_limit_exceeded || '最多可上传三张图片')
      return
    }
    if (!dataset.item_id && !dataset.draft_token) {
      douMsg(page.data.lang?.file_draft_invalid || '上传凭证已失效，请刷新页面重试')
      return
    }

    const selection = await wx.chooseImage({
      count: remaining,
      sizeType: ['original', 'compressed'],
      sourceType: ['album', 'camera'],
    }).catch((error: WechatMiniprogram.GeneralCallbackResult) => {
      if (error.errMsg && error.errMsg.indexOf('cancel') !== -1) {
        return null
      }
      throw new Error(error.errMsg)
    })
    if (!selection) {
      return
    }

    const isComment = dataset.module === 'comment'
    const url = route(isComment ? 'comment.user.filebox' : 'user.filebox')
    const formData = isComment
      ? { item_id: dataset.item_id }
      : {
          type: dataset.type || 'gallery',
          module: dataset.module,
          item_id: dataset.item_id || '',
          folder: dataset.folder || 'no',
          draft_token: dataset.draft_token || '',
        }

    let firstError: unknown = null
    for (const imagePath of selection.tempFilePaths.slice(0, remaining)) {
      try {
        const data = await uploadFile<GalleryResponse>(url, imagePath, isComment ? 'gallery' : 'boxfield', formData)
        updateGalleryList(page, data, isComment)
      } catch (error) {
        if (!firstError) {
          firstError = error
        }
      }
    }
    if (firstError) {
      throw firstError
    }
  })
}

/** 删除已上传图片，成功后更新列表。 */
export function fileDel(page: GalleryPage, event: WechatMiniprogram.TouchEvent): Promise<void> {
  const dataset = event.currentTarget.dataset

  return runGalleryAction(page, async () => {
    const isComment = dataset.module === 'comment'
    const formData = isComment
      ? { number: dataset.number, item_id: dataset.item_id }
      : { number: dataset.number, draft_token: dataset.draft_token || '' }
    const data = await http.post<GalleryResponse>(route(isComment ? 'comment.user.filedel' : 'user.filedel'), formData)
    updateGalleryList(page, data, isComment)
  })
}

/**
 * 通用 multipart 上传（wx.uploadFile）。
 *
 * wx.uploadFile 返回字符串，需手动解析 API 信封；失败统一 reject ApiError。
 */
export function uploadFile<T = any>(
  url: string,
  filePath: string,
  name: string,
  formData?: Record<string, any>,
  timeout?: number
): Promise<T> {
  const session = currentAuthSession()
  const header = { Authorization: 'Bearer ' + (wx.getStorageSync('api_token') || '') }
  return new Promise(function (resolve, reject) {
    wx.uploadFile({
      url,
      filePath,
      name,
      formData: formData || {},
      timeout,
      header: {
        Authorization: header.Authorization,
        'Content-Type': 'application/x-www-form-urlencoded',
      },
      success(res) {
        if (session !== currentAuthSession()) {
          reject(staleSessionError())
          return
        }
        const status = (res && res.statusCode) || 0
        let raw: any = {}
        try {
          raw = res && res.data ? JSON.parse(res.data) : {}
        } catch (e) {
          raw = {}
        }
        const code = raw && typeof raw.code === 'string' ? raw.code : ''
        if (status < 200 || status >= 300 || code !== 'OK') {
          const error = new ApiError({
              code: code || 'HTTP_' + status,
              message: (raw && raw.message) || '请求失败',
              statusCode: status,
              errors: raw && raw.errors ? raw.errors : {},
              data: raw && raw.data ? raw.data : {},
              request_id: raw && raw.request_id ? raw.request_id : '',
          })
          runErrorInterceptors(error, { url, method: 'POST', header })
          reject(error)
          return
        }
        resolve((raw.data && typeof raw.data === 'object' ? raw.data : {}) as T)
      },
      fail(err) {
        reject(
          new ApiError({
            code: 'NETWORK_ERROR',
            message: (err && err.errMsg) || '网络异常',
            statusCode: 0,
          })
        )
      },
    })
  })
}
