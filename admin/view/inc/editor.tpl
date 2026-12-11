<!-- {if $js neq 'no'} -->
<!-- {if $site.editor eq 'vditor'} -->
<link href="{$site.admin_url}editor/vditor/dist/index.css" rel="stylesheet" type="text/css">
<script type="text/javascript" src="{$site.admin_url}editor/vditor/dist/index.js"></script>
<script type="text/javascript" src="{$site.admin_url}editor/vditor/paste.js"></script>
<script type="text/javascript" src="{$site.admin_url}editor/vditor/init.js"></script>
<script>var cur_editor = "vditor";</script>
<!-- {else} -->
<script type="text/javascript" src="{$site.admin_url}editor/ueditor/ueditor.config.js"></script>
<script type="text/javascript" src="{$site.admin_url}editor/ueditor/ueditor.all.js"></script>
<script type="text/javascript" src="{$site.admin_url}editor/ueditor/init.js"></script>
<script>var cur_editor = "ueditor";</script>
<!-- {/if} -->
<!-- {/if} -->
<div id="{$name}Editor" class="editor">
 <div class="editor-bar">
  <div class="editor-bar-left">
   <!-- {if $paid_use} -->
   <div class="editor-btn" onClick="editorInsert('{$name}', '<hr/>');">
    <span class="btn-file">{$lang.insert_paid_use_line}</span>
   </div>
   <!-- {/if} -->
   <!-- {if $hide_upload neq 1} -->
   <div id="{$name}File" class="editor-btn"
    data-file-type="content"
    data-file-target="{$name}"
    data-file-module="{$cur}"
    data-file-item-id="{$item_id}"
    data-file-draft-token="{$draft_token}"
    {if $language_pack}data-file-language-pack="{$language_pack}"{/if}
    data-file-editor="cur_editor">
    <span class="btn-file" data-file-pick>{$lang.file_insert_image}</span>
    <span class="file-status" style="display:none"><img src="images/loader.gif" alt="uploading"/></span>
   </div>
   <div class="editor-btn"
    data-file-type="content"
    data-file-target="{$name}"
    data-file-module="{$cur}"
    data-file-item-id="{$item_id}"
    data-file-draft-token="{$draft_token}"
    {if $language_pack}data-file-language-pack="{$language_pack}"{/if}
    data-file-editor="cur_editor"
    data-file-chunk-bytes="{$attachment_chunk_bytes}"
    data-file-extensions="{$upload_single_extensions}">
    <span class="btn-file" data-file-pick>{$lang.file_insert_media}</span>
    <span class="file-status" style="display:none"><img src="images/loader.gif" alt="uploading"/></span>
    <ul data-file-role="errors"></ul>
   </div>
   <!-- {/if} -->
  </div>
  <div class="editor-bar-right">
   <!-- {if $hide_upload neq 1} -->
   <span class="editor-text">
    <label>
     <input name="content_remote_image_local" type="checkbox"> {$lang.file_remote_image_local}</label>
   </span>
   <a class="editor-text js-post" href="{url link='admin.tool.editor'}">{if $site.editor eq 'vditor'}切换为传统编辑器{else}切换为markdown编辑器{/if}</a>
   <!-- {/if} -->
   <span class="editor-text btn-fullscreen" onclick="btnFullscreen('{$name}')"><em class="yes">{$lang.fullscreen}</em><em class="no">{$lang.fullscreen_exit}</em></span>
  </div>
 </div>
 <!-- {if $site.editor eq 'vditor'} -->
 <div class="editor-content">
  <div id="{$name}" class="editor-class"></div>
 </div>
 <!-- {if $input_name} -->
 <textarea id="{$name}Textarea" name="{$input_name}" style="display: none;">{$value|escape}</textarea>
 <!-- {else} -->
 <textarea id="{$name}Textarea" name="{$name}" style="display: none;">{$value|escape}</textarea>
 <!-- {/if} -->
 <!-- {else} -->
 <!-- {if $input_name} -->
 <script id="{$name}" name="{$input_name}" type="text/plain" class="editor-class"></script>
 <!-- {else} -->
 <script id="{$name}" name="{$name}" type="text/plain" class="editor-class"></script>
 <!-- {/if} -->
 <textarea id="{$name}Initial" hidden>{$value|escape}</textarea>
 <!-- {/if} -->
</div>