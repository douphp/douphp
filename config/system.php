<?php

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
 * 系统恒定常量（区别于 config/module.php 的"用户可调模块账本"）。
 *
 * 本文件承载框架层固定配置，不随模块安装/卸载改写，由
 * {@see \Dou\Core\Service\System\SystemConstantsReader} 读取后灌入 Config 的
 * `system.*` 命名空间（与 `setting.*` 的模块账本分离）。
 */

return [
    // 前台路由层固定内建模块（不依赖 module.all_module 的启用判定），仅服务前台路由判定，
    // 含 captcha/sitemap/llms 这些非小程序端点
    'front_fixed_module' => ['index', 'page', 'search', 'captcha', 'sitemap', 'llms'],

    // 小程序内建模块（始终注册进 app.json，且对应模块需有 API 控制器）。
    // 与 front_fixed_module 完全独立：小程序无 captcha/sitemap/llms 页面
    'miniprogram_builtin_module' => ['index', 'page', 'search'],

    // 前台保留 URL 首段（不可被模块短名占用）
    'reserved_first_segment' => ['llms', 'sitemap', 'captcha', 'search', 'category', 'index', 'plugin'],

    // 小程序专属页（无对应业务模块，直接登记进 app.json）
    'miniprogram_extra_page' => ['pages/debug/debug'],

    // 不参与小程序 app.json 生成的 single 模块（系统型 / 容器型，无小程序页面）
    'miniprogram_no_handle' => ['plugin', 'language', 'weixin', 'attribute', 'email'],

    // 不进前台主导航目标下拉的 single 模块（系统型 / 容器型，无前台分类入口）
    // sms：仅后台短信配置，无前台页面与路由，不得作为导航跳转目标
    'nav_hidden_single' => ['plugin', 'language', 'sms'],

    // 后台菜单 / 工作台 / 首页统计隐藏的系统级 single 模块
    'admin_hidden_single' => ['language'],

    // 后台自定义模板开关：空数组=关闭；写入槽位名则启用对应 admin/view/<槽位>.custom.htm（需自行创建该文件）。
    // 可选槽位：header / sidebar / toolbar / index（如 ['sidebar'] 用 sidebar.custom.htm 覆盖内置侧栏）
    'admin_theme_custom' => [],

    // 支持向量的环境可新增向量列的表（不含前缀），手工备份页按实际存在的表提供整组勾选。
    'backup_vector_tables' => ['chat_knowledge_chunk'],
];
