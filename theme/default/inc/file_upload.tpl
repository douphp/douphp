<!-- FileBox Upload
 +----------------------------------------------------------
 * file 模块 · 前台多图 / 附件上传片段（通用能力，不归属任何业务模块）
 *
 * 用法：include file="inc/file_upload.tpl" 具名传参
 * 入参（variant / target 必填，其余按需传）：
 *   variant     必填，gallery（多图）| attachment（附件）
 *   target      上传通道名，同页唯一，仅 a-z0-9_
 *   module      落盘模块名，如 form / aftersale，仅 a-z0-9_
 *   item_id     编辑场景业务主键；新建场景传空串并改传 draft_token
 *   draft_token 页面全局草稿 token（草稿键由服务端按 md5(token_target) 派生）
 *   list_html   已有文件 HTML，新建场景恒传空串
 *   extensions  允许的扩展名，逗号分隔，空串走平台默认
 *   max_size    单文件上限 KB，0 走磁盘默认
 *   img_width   图片最大宽度，0 不缩放；attachment 恒为 0
 *   accept      文件选择器 accept；gallery 缺省 image/*，attachment 空串按 extensions 派生
 *   max_count   最多文件数；0 / 空 = 不限
 *
 * 依赖：js/file.js（必须）。前台不提供裁剪，尺寸由服务端按 img_width 缩放。
 *
 * 行为全部由容器上的 data-file-* 驱动（见 js/file.js 头部契约），模板不再内联 onclick。
 * 上传与删除请求统一走 route('file.box') / route('file.destroy')，token 取页面隐藏域。
 * 与后台 inc/file_upload.tpl 是两份独立片段：后台走 mask 卡片，前台走文本行。
 +----------------------------------------------------------
-->
{if $dou.auth.is_login}
<div class="fileBox"
 data-file-type="{if $variant eq 'attachment'}attach{else}gallery{/if}"
 data-file-target="{$target}"
 data-file-module="{$module}"
 data-file-item-id="{$item_id}"
 data-file-draft-token="{$draft_token}"
 data-file-extensions="{$extensions}"
 data-file-max-size="{$max_size}"
 data-file-accept="{if $accept}{$accept}{elseif $variant neq 'attachment'}image/*{/if}"
 data-file-max-count="{if $max_count}{$max_count}{else}0{/if}"
 data-file-img-width="{if $variant eq 'attachment'}0{else}{$img_width}{/if}">
 <ul class="fileAdd">
  <li class="btnFile" data-file-pick>{if $variant eq 'attachment'}{$lang.file_btn_attach}{else}{$lang.btn_upload}{/if}</li>
  <li class="fileStatus" style="display:none"><img src="images/loader.gif" alt="uploading" /></li>
 </ul>
 <ul class="fileList{if $variant eq 'attachment'} file-list-attach{/if}" data-file-role="list">{$list_html nofilter}</ul>
</div>
{else}
<p class="cueGray">{$lang.file_login_required} <a href="{url link='user.login'}">{$lang.user_login_nav}</a></p>
{/if}
