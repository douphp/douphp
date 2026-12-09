import { authStore } from '../stores/auth.js'

/** 校验登录页可续接的预约选择。 */
export function bookingQuery(options?: Record<string, string | undefined>): string {
  const id = String(options?.book_item_id || '')
  const date = String(options?.book_date || '')
  const time = String(options?.book_start_time || '')
  if (!/^[1-9]\d*$/.test(id) || !/^\d{4}-\d{2}-\d{2}$/.test(date) || !/^(?:[01]\d|2[0-3]):[0-5]\d$/.test(time)) return ''
  return 'book_item_id=' + id + '&book_date=' + date + '&book_start_time=' + encodeURIComponent(time)
}

/** 按固定路由返回预约确认页，由接口重新校验号源。 */
export function returnToBooking(query: string): boolean {
  if (!query) return false
  wx.redirectTo({ url: '/pages/book/contact?' + query.replace('book_item_id=', 'id=').replace('&book_date=', '&date=').replace('&book_start_time=', '&start_time=') })
  return true
}

/** 保留预约选择，按当前登录状态进入登录或确认页。 */
export function openBookingContact(id: number | string, date: string, time: string) {
  const query = bookingQuery({ book_item_id: String(id), book_date: date, book_start_time: time })
  if (!query) return
  authStore.restore().then(() => {
    if (authStore.is_login) {
      wx.navigateTo({ url: '/pages/book/contact?id=' + id + '&date=' + date + '&start_time=' + encodeURIComponent(time) })
    } else {
      wx.navigateTo({ url: '/pages/user/login_weixin?' + query })
    }
  })
}
