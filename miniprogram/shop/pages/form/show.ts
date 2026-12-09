// pages/form/show.ts
import { createStoreBindings } from '../../libs/mobx-miniprogram-bindings/index.js'
import { authStore, commonStore } from '../../stores/index.js'
import { http } from '../../services/http.js'
import { route } from '../../utils/route.js'
import { isTabBarPath, normalizePagePath } from '../../utils/tabbar.js'
import { douMsg, showShareMenu } from '../../utils/ui.js'

Page({
  data: {
    post_data: [],
    pickerIndexes: {},
    success: false,
    captchaImage: '',
    captchaChallenge: '',
    captchaAnswer: '',
    captchaLoading: false,
  } as Record<string, any>,

  onLoad(options) {
    const that = this

    showShareMenu()

    this.storeBindings = createStoreBindings(this, {
      store: commonStore,
      fields: ['site', 'lang', 'data', 'param', 'features'],
    })

    http
      .get(route('form.show', { id: options.id }), {
        post_data: that.data.post_data,
      })
      .then(function (data) {
        const initIndexes: Record<string, number> = {}
        const postData = { ...data.post_data }
        data.form.elements_list.forEach(function (elements: any) {
          if (elements.type == 'select' || elements.type == 'radio') {
            const index = Math.max(0, elements.option.indexOf(postData[elements.slug]))
            postData[elements.slug] = elements.option[index] || ''
            if (elements.type == 'select') {
              initIndexes[elements.slug] = index
            }
          }
        })

        that.setData({
          title: data.form.name,
          form: data.form,
          post_data: postData,
          pickerIndexes: initIndexes,
        })

        wx.setStorageSync('shareTitle', data.form.name)
        if (data.form.captcha_required) that.refreshCaptcha()
      })
      .catch(function (err) {
        douMsg(err.message || 'request_failed')
      })
  },

  onUnload() {
    this.removeCaptchaImage()
    if (this.storeBindings) {
      this.storeBindings.destroyStoreBindings()
    }
  },

  removeCaptchaImage() {
    const image = this.data.captchaImage
    if (image) wx.getFileSystemManager().unlink({ filePath: image })
  },

  updateCaptchaAnswer(e: WechatMiniprogram.CustomEvent) {
    this.setData({ captchaAnswer: e.detail.value })
  },

  async refreshCaptcha() {
    if (this.data.captchaLoading || !this.data.form?.form_id) return
    this.removeCaptchaImage()
    this.setData({ captchaLoading: true, captchaImage: '', captchaAnswer: '', captchaChallenge: '' })
    try {
      const data = await http.get(route('form.captcha', { id: this.data.form.form_id }), {}, { dedupe: false })
      const path = wx.env.USER_DATA_PATH + '/form-captcha-' + Date.now() + '-' + Math.random().toString(36).slice(2) + '.png'
      wx.getFileSystemManager().writeFileSync(path, data.image, 'base64')
      this.setData({ captchaImage: path, captchaChallenge: data.challenge })
    } catch (err) {
      douMsg((err as Error).message || 'request_failed')
    } finally {
      this.setData({ captchaLoading: false })
    }
  },

  formSubmit(e: WechatMiniprogram.CustomEvent) {
    const that = this

    if (!that.data.form) return
    const requiresLogin = !!that.data.form.require_login
    const ready = requiresLogin ? authStore.ensureLogin() : Promise.resolve(true)
    ready.then(function (ok) {
      if (!ok) return
      const post = { ...e.detail.value }
      if (that.data.form.captcha_required) {
        if (!that.data.captchaChallenge || !post.captcha) {
          douMsg(that.data.lang.captcha_wrong || '请输入验证码')
          return
        }
        post.captcha_challenge = that.data.captchaChallenge
      }
      that.data.form?.elements_list.forEach(function (elements: any) {
        if (elements.type == 'select' || elements.type == 'radio') {
          post[elements.slug] = that.data.post_data[elements.slug]
        }
      })
      http
        .post(route('form.submit'), {
          post: JSON.stringify(post),
        })
        .then(function (data) {
          const redirectUrl = typeof data.redirect_url === 'string' ? data.redirect_url.trim() : ''
          // API 默认落点是网页成功页，小程序只跳转自身页面。
          const target = /^\/?pages(?:\/[\w-]+)+(?:\?|$)/.test(redirectUrl)
            ? '/' + redirectUrl.replace(/^\//, '')
            : ''
          that.setData({ success: true })
          const pageUrl = isTabBarPath(target) ? '/' + normalizePagePath(target) : target
          douMsg(data.message || that.data.lang.consultation_insert_success, pageUrl)
        })
        .catch(function (err) {
          douMsg(err.message || 'request_failed')
          if (that.data.form.captcha_required) that.refreshCaptcha()
        })
    })
  },

  selectChange(e: WechatMiniprogram.CustomEvent) {
    const name = e.currentTarget.dataset.name
    this.setData({
      ['pickerIndexes.' + name]: e.detail.value,
      ['post_data.' + name]: e.currentTarget.dataset.option[e.detail.value],
    })
  },

  radioChange(e: WechatMiniprogram.CustomEvent) {
    const name = e.currentTarget.dataset.name
    this.setData({
      ['post_data.' + name]: e.detail.value,
    })
  },

  onShareAppMessage() {
    return { title: wx.getStorageSync('shareTitle') }
  },

  douNavigateTo(e: WechatMiniprogram.TouchEvent) {
    wx.navigateTo({ url: e.currentTarget.dataset.url })
  },

  douSwitchTab(e: WechatMiniprogram.TouchEvent) {
    wx.switchTab({ url: e.currentTarget.dataset.url })
  },
})
