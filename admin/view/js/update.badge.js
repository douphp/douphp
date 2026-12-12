/**
 * DouPHP®
 * ------------------------------------------------------------------------------------
 * 版权所有 2013-2026 漳州豆壳网络科技有限公司，并保留所有权利。
 * 网站地址: http://www.douphp.com
 * ------------------------------------------------------------------------------------
 * 这不是一个自由软件！您只能在遵守授权协议前提下对程序代码进行修改和使用；不允许对程序代码以任何形式任何目的的再发布。
 * 授权协议: http://www.douphp.com/license.html
 * ------------------------------------------------------------------------------------
 * Author: DouCo® Co.,Ltd.
 * Release Date: 2026-12-12
 */

/**
 * 后台侧栏「更新角标」静默刷新
 *
 * 暴露 window.DouUpdateBadge：
 *   - refresh(force)：AJAX 拉取 index/update_number，静默更新角标（失败不提示、不阻塞页面）；
 *     force=true 时带 force=1，跳过服务端 10 分钟节流强制刷新（升级完成后即时同步）。
 *   - apply(unum)：按计数直接更新 DOM，供 refresh 之外复用。
 *
 * 首页由 index.htm 在未关闭升级提示时于 DOM ready 后自动调用 refresh(false)；
 * cloud/install 页由 cloud.js 在 finalize 后调用 refresh(true)。
 */
(function ($) {
  "use strict";

  // $unum 键 → 侧栏角标落点选择器（与 sidebar.tpl 现有角标位置一致）
  // system 同时落在设置项与「设置 > 系统更新」子项，requires 保证无 cloud 权限的账号不注入
  var BADGE_MAP = [
    { key: 'system', requires: 'li[data-child="update"]', targets: ['li[data-id="setting"] > a > em', 'li[data-child="update"] > a > em'] },
    { key: 'plugin', requires: 'li[data-id="plugin"][data-installed="1"]', targets: ['li[data-id="plugin"][data-installed="1"] > a > em'] },
    { key: 'miniprogram', targets: ['li[data-id="miniprogram"] > a > em'] },
    { key: 'theme', targets: ['li[data-id="theme"] > a > em'] }
  ];

  function setBadge(selector, count) {
    var $ems = $('#dou-sidebar ' + selector);
    if (!$ems.length) { return; }

    var n = parseInt(count, 10);
    if (isNaN(n) || n < 0) { n = 0; }

    $ems.each(function () {
      var $em = $(this);
      var $badge = $em.children('.badge').first();
      if (n > 0) {
        if (!$badge.length) {
          $badge = $('<span class="badge"><span></span></span>').appendTo($em);
        }
        $badge.children('span').first().text(n);
        $badge.show();
      } else if ($badge.length) {
        $badge.remove();
      }
    });
  }

  function apply(unum) {
    if (!unum || typeof unum !== 'object') { return; }
    for (var i = 0; i < BADGE_MAP.length; i++) {
      var entry = BADGE_MAP[i];
      if (entry.requires && !$('#dou-sidebar ' + entry.requires).length) { continue; }
      var targets = entry.targets || [];
      for (var j = 0; j < targets.length; j++) {
        setBadge(targets[j], unum[entry.key]);
      }
    }
  }

  function refresh(force) {
    var url;
    try {
      url = route('admin.index.update_number');
    } catch (e) {
      return;
    }
    $.ajax({
      url: url,
      type: 'GET',
      data: force ? { force: 1 } : {},
      dataType: 'json'
    }).done(function (resp) {
      var data = resp && resp.data ? resp.data : resp;
      if (!data || data.closed) { return; }
      apply(data.unum);
    }).fail(function () {
      // 静默失败：角标沿用服务端首屏渲染值，不打扰用户
    });
  }

  window.DouUpdateBadge = { refresh: refresh, apply: apply };
})(jQuery);
