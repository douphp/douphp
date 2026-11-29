export function downloadAttachment(event: WechatMiniprogram.TouchEvent) {
  const url = event.currentTarget.dataset.link
  if (!url) return

  const copyLink = () => wx.showModal({
    content: '无法预览附件，是否复制下载链接？',
    success(result) {
      if (result.confirm) wx.setClipboardData({ data: url })
    },
  })

  wx.downloadFile({
    url,
    success(result) {
      if (result.statusCode !== 200) {
        copyLink()
        return
      }
      wx.openDocument({ filePath: result.tempFilePath, showMenu: true, fail: copyLink })
    },
    fail: copyLink,
  })
}
