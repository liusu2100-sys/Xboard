// 未登录的人打开网站根地址时显示什么：home（宣传首页，默认）或 login（登录页）。
// 由主题设置「未登录访问网站时显示」决定；单独成文件，路由引用时不会把首页代码打进入口包。
export function guestEntry(settings = window.settings || {}) {
  return settings.home?.guest_entry === 'login' ? 'login' : 'home'
}
