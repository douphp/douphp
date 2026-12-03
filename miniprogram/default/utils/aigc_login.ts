const LOGIN_PAGE = 'pages/user/login_weixin'
const APP_SLUG = /^[a-z0-9]+(?:[-_][a-z0-9]+)*$/

/** 为 AI 应用登录保留当前页面及应用标识。 */
export function aigcLoginUrl(page: 'app' | 'chat' | 'package' | 'user' | 'works', slug = ''): string {
  if ((page === 'app' || page === 'chat') && (!APP_SLUG.test(slug) || slug.length > 50)) {
    return '/' + LOGIN_PAGE
  }
  const target = '/pages/aigc/' + page + (slug ? '?slug=' + slug : '')
  return '/' + LOGIN_PAGE + '?return_aigc=' + encodeURIComponent(target)
}

/** 登录成功后只返回允许的 AI 应用页面。 */
export function returnToAigcAfterLogin(): boolean {
  const pages = getCurrentPages()
  for (let index = pages.length - 1; index >= 0; index--) {
    const page = pages[index]
    const value = page.route === LOGIN_PAGE && page.options && page.options.return_aigc
    if (!value) continue

    let target: string
    try {
      target = decodeURIComponent(value)
    } catch (error) {
      return false
    }
    const app = /^\/pages\/aigc\/(?:app|chat)\?slug=([a-z0-9_-]{1,50})$/.exec(target)
    if (!(app && APP_SLUG.test(app[1])) && !/^\/pages\/aigc\/(?:package|user|works)$/.test(target)) {
      return false
    }

    if (index === pages.length - 1) {
      wx.redirectTo({ url: target })
    } else {
      wx.reLaunch({ url: target })
    }
    return true
  }
  return false
}
