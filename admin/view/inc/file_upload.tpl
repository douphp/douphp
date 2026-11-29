<!-- Admin File Upload
 +----------------------------------------------------------
 * file 模块 · 后台上传组件（gallery / attachment 共用容器）
 *
 * 入参：
 *   target       必填，上传通道名；同页唯一，仅 a-z0-9_；决定字段名 {target}_file[] 与上传 target
 *   variant      必填，gallery（相册）| attachment（附件）
 *   module       落盘模块名；缺省回退页面级 $cur
 *   item_id      编辑场景业务主键；缺省回退页面级 $item_id
 *   draft_token  页面草稿 token；mode=single 时传 $single_attachment.token
 *   list_html    已有文件 HTML（服务端预取）
 *   mode         仅 attachment：single（单文件随表单保存）| multi（附件列表，缺省）
 *   gallery_crop 仅 gallery：裁剪复选是否默认勾选（会话记忆）
 *   crop_ratio   仅 gallery：裁剪比例 "W/H"；缺省空串 = 自由比例
 *   accept       文件选择器 accept；gallery 缺省 image/*
 *   max_count    最多文件数；0 / 空 = 不限
 *   extensions   允许扩展名（逗号分隔）；附件按模式取基线，分片上传仅允许收紧
 *   max_size     单文件上限 KB；空 / 0 走平台基线，附件分片按整文件计算
 *   img_width    图片最大宽度；空串由服务端兜底
 *
 * 页面级变量（未显式传参时回退）：$cur / $item_id / $draft_token /
 *   $upload_attach_extensions / $upload_single_extensions / $attachment_chunk_bytes / $site / $lang
 *
 * 依赖：js/file.uploader.js（必须）；js/common.js 提供 flashUpdated / douCrop / 裁剪偏好上报。
 * 行为全部由容器上的 data-file-* 驱动，模板不内联 onclick，不输出容器 / 列表 id。
 +----------------------------------------------------------
-->
<div class="file-upload file-{$variant}"
 data-file-type="{if $variant eq 'gallery'}gallery{elseif $mode eq 'single'}single{else}attach{/if}"
 data-file-target="{$target}"
 data-file-module="{if $module}{$module}{else}{$cur}{/if}"
 data-file-item-id="{if $item_id}{$item_id}{else}0{/if}"
 data-file-draft-token="{$draft_token}"
 data-file-accept="{if $accept}{$accept}{elseif $variant eq 'gallery'}image/*{/if}"
 data-file-max-count="{if $max_count}{$max_count}{else}0{/if}"
 data-file-extensions="{if $extensions}{$extensions}{elseif $variant eq 'attachment' && $mode eq 'single'}{$upload_single_extensions}{elseif $variant eq 'attachment'}{$upload_attach_extensions}{/if}"
 data-file-max-size="{if $max_size}{$max_size}{/if}"
 data-file-img-width="{if $img_width}{$img_width}{/if}"
 {if $variant eq 'gallery'}data-crop-ratio="{$crop_ratio}"
 {else}data-file-chunk-bytes="{$attachment_chunk_bytes}"{/if}>
 <!-- {if $mode eq 'single'} -->
 <input type="hidden" name="file_form_token" value="{$draft_token}" />
 <input type="hidden" name="file_action" value="" />
 <input type="hidden" name="file_selection" value="" />
 <!-- {/if} -->
 <ul class="file-add">
  <li class="btn-file">
   <div class="file-upload-stage"><i class="file-placeholder {if $variant eq 'gallery'}bi-plus-lg{else}bi-paperclip{/if}"></i></div>
   <!-- {if $variant eq 'gallery'} -->
   <div class="file-rail">
    <i class="file-rail-icon bi-scissors" aria-hidden="true"></i>
    <label class="file-crop-check" title="{$lang.crop_on_upload}"><input type="checkbox" class="file-crop-pref" data-crop-scope="gallery"{if $gallery_crop} checked="checked"{/if} /></label>
   </div>
   <!-- {/if} -->
  </li>
  <li class="file-status" style="display:none"><img src="images/loader.gif" alt="uploading" /></li>
 </ul>
 <ul class="file-list" data-file-role="errors" aria-live="polite"></ul>
 <ul class="file-list" data-file-role="list">
  {$list_html nofilter}
 </ul>
</div>
