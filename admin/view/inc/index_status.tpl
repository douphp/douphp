<div class="index-box">
 <h2>{$lang.title_admin_log}<em>（{$lang.manager_log_created_at}/{$lang.manager_log_username}/{$lang.manager_log_ip}）</em></h2>
 <div class="admin-log">
  <!-- {foreach from=$log_list name=log_list item=log} -->
  <dl{if $log@last} class="last"{/if}>
   <dd class="date">{$log.ip}</dd>
   <dt>{$log.created_at}</dt>
   <dd class="name">{$log.username}</dd>
  </dl>
  <!-- {/foreach} -->
 </div>
</div>
<div class="index-box">
 <h2>{$lang.title_sys_info}</h2>
 <div class="site-info">
  <ul>
   <li>{$lang.php_version}：{$sys_info.php_ver}</li>
   <li>{$lang.max_filesize}：{$sys_info.max_filesize}</li>
   <li>{$lang.gd}：{$sys_info.gd}</li>
   <li>{$lang.zlib}：{$sys_info.zlib}</li>
   <li>{$lang.timezone}：{$sys_info.timezone}</li>
   <li>{$lang.socket}：{$sys_info.socket}</li>
   <li>{$lang.cloud_connect}：<span id="cloud-connect-status"{if $sys_info.cloud_connect_refresh} data-url="{url link='admin.index.cloud_health'}"{/if}>{$sys_info.cloud_connect}</span></li>
  </ul>
  <ul class="last long">
   <li>{$lang.mysql_version}：{$sys_info.mysql_ver}</li>
   <li>{$lang.os}：{$sys_info.os}({$sys_info.ip})</li>
   <li>{$lang.web_server}：{$sys_info.web_server}</li>
  </ul>
 </div>
</div>
<!-- {if $sys_info.cloud_connect_refresh} -->
<script type="text/javascript">
{literal}
$(function () {
  var status = $('#cloud-connect-status');
  var url = status.attr('data-url');
  if (!url) { return; }
  $.ajax({ url: url, type: 'GET', dataType: 'json' }).done(function (response) {
    if (response.code !== 'OK' || !response.data) { return; }
    status.text(response.data.text);
    $('#cloud-connect-warning').toggle(response.data.status === 'fail');
  });
});
{/literal}
</script>
<!-- {/if} -->
