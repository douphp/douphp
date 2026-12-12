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

// 雲端服務
$_LANG['cloud'] = '雲端服務';
$_LANG['cloud_buy_vip'] = '開通VIP會員';
$_LANG['cloud_admin_home'] = '返回管理中心';
$_LANG['cloud_handle'] = '線上安裝';
$_LANG['cloud_update_home'] = '返回更新首頁';
$_LANG['cloud_module'] = '模組';
$_LANG['cloud_module_home'] = '返回模組管理中心';
$_LANG['cloud_module_enter'] = '進入模組';
$_LANG['cloud_plugin'] = '外掛';
$_LANG['cloud_plugin_enable'] = '啟用外掛';
$_LANG['cloud_plugin_home'] = '返回外掛管理中心';
$_LANG['cloud_theme'] = '模板';
$_LANG['cloud_theme_enable'] = '啟用模板';
$_LANG['cloud_theme_home'] = '返回模板管理中心';
$_LANG['cloud_mobile_theme_home'] = '返回手機版模板管理';
$_LANG['cloud_miniprogram'] = '小程式';
$_LANG['cloud_miniprogram_home'] = '返回小程式管理中心';
$_LANG['cloud_system'] = '系統';
$_LANG['cloud_handle_success'] = '安裝成功';
$_LANG['cloud_title_install'] = '正在安裝';
$_LANG['cloud_title_install_for_theme'] = '正在安裝模板 d% 所需的';
$_LANG['cloud_title_update'] = '正在更新';
$_LANG['cloud_order'] = '購買';
$_LANG['cloud_order_submit'] = '送出訂單';

// 提示訊息
$_LANG['cloud_frame_cue'] = '這個功能需要 iframe 的支援。您可能禁止了 iframe 的顯示，或您的瀏覽器不支援此功能。';
$_LANG['cloud_pay_fail'] = '付款失敗';
$_LANG['cloud_pay_success'] = '付款成功';
$_LANG['cloud_closed'] = '系統已關閉線上升級功能，請先開啟！';
$_LANG['cloud_connect_failed'] = '無法連接雲端服務，請稍後重試或檢查雲端服務地址設定。';
$_LANG['cloud_api_base_missing'] = '未設定雲端服務介面地址，無法使用線上安裝等功能。';

// 解壓縮
$_LANG['cloud_unzip_ing'] = '正在解壓縮安裝包…';
$_LANG['cloud_unzip_wrong'] = '壓縮包解壓失敗';
$_LANG['cloud_writeable_denied'] = '以下目錄沒有寫入權限：%s。安裝/升級需要寫入全站關鍵目錄，請將站點根目錄及其全部子目錄設置為可寫（Linux 下可遞歸 chmod 777）後重試；安裝完成後建議收回 config/ 目錄的寫權限。';
$_LANG['cloud_unzip_missing'] = '未找到已下載的安裝包檔案，請關閉本頁後重新發起安裝或更新。';

// 下載
$_LANG['cloud_down_ing_0'] = '正在從 ';
$_LANG['cloud_down_ing_1'] = ' 下載安裝包…';
$_LANG['cloud_down_wrong'] = '下載失敗';
$_LANG['cloud_local_zip_missing'] = '未在 cache 目錄找到本地安裝包，請將模組壓縮包（與模組標識同名的 .zip）放到 cache 後再試。';
$_LANG['cloud_down_upstream_not_found'] = '雲端未找到該安裝包（可能版本或編號不存在），請確認後再試。';
$_LANG['cloud_down_upstream_unavailable'] = '下載服務暫時不可用或上游鏡像無法存取，請稍後再試。';
$_LANG['cloud_down_upstream_misconfigured'] = '雲端下載服務未正確設定上游地址，請聯絡管理員。';
$_LANG['cloud_down_login_required'] = '目前雲帳號沒有該資源的下載權限。';
$_LANG['cloud_down_invalid_package'] = '下載內容不是有效的安裝包（未獲得該資源權限或資源不存在），請確認後重試。';
$_LANG['cloud_down_truncated'] = '安裝包下載不完整（傳輸中斷或已損壞），已自動重試仍未成功，請稍後重試或檢查網路/下載服務。';
$_LANG['cloud_package_hash_mismatch'] = '安裝包完整性校驗未通過（下載檔案與雲端 sha256 不一致），已刪除並中止本次安裝，請重試或檢查下載鏈路。';
$_LANG['cloud_package_hash_ok'] = '安裝包完整性校驗通過。';
$_LANG['cloud_package_hash_skipped'] = '雲端未下發 sha256，跳過完整性校驗。';

// 安裝
$_LANG['cloud_install_ing'] = '正在安裝 ';
$_LANG['cloud_install_0'] = '安裝 ';
$_LANG['cloud_install_1'] = ' 成功';
$_LANG['cloud_install_next'] = '即將安裝下一個模組';
$_LANG['cloud_install_theme'] = '即將安裝模板';
$_LANG['cloud_below_mini_version_support'] = '您的系統版本過低，請升級後重新安裝！';
$_LANG['cloud_install_repeat'] = '已經存在，不要重複安裝';
$_LANG['cloud_theme_logo_kept'] = '已保留模板 Logo 圖片：d%（升級不覆蓋站點自訂 Logo）';
$_LANG['cloud_sql_repeat'] = '資料表已經存在於資料庫中，不要重複安裝';
$_LANG['cloud_sql_wrong'] = '資料庫無法匯入、';
$_LANG['cloud_systemfile_wrong'] = '無法修改系統設定檔案';
$_LANG['cloud_files_wrong'] = '檔案複製失敗：d%（請檢查目錄寫入權限後重試）';
$_LANG['cloud_files_wrong_count'] = '共 d% 個檔案複製失敗（僅顯示前 10 筆，詳見伺服器錯誤日誌）';

// 模組 manifest / 版本來源（模組版本連結化）
$_LANG['cloud_module_version_missing'] = '缺少模組版本資訊，請從官網後台重新取得安裝/升級連結';
$_LANG['cloud_module_manifest_missing'] = '模組包缺少 _action/manifest.php，請重新打包';
$_LANG['cloud_module_mini_version_missing_log'] = '未提供最低系統版本，跳過版本門檻校驗';

// 擴充初始化物料（_action/resources）
$_LANG['cloud_theme_init_deprecated'] = '該模板包仍使用舊版 _init 初始化目錄，演示資料已跳過；請重新打包為 _action/resources（images + sql）。';

// 線上安裝多步流程（cloud/install）
$_LANG['cloud_install_retry'] = '重新安裝';
$_LANG['cloud_install_session_missing'] = '安裝會話已過期或不存在，請返回安裝入口重新發起';
$_LANG['cloud_install_request_failed'] = '安裝步驟請求失敗（網路中斷、逾時或服務端返回了非 JSON）。解壓大包時若較慢，請在伺服器上適當提高 max_execution_time 與可用記憶體。';
$_LANG['cloud_install_step_failed_generic'] = '安裝步驟失敗，請稍後重試或查看伺服器與 PHP 錯誤日誌。';
$_LANG['cloud_install_offline_btn'] = '離線升級';
$_LANG['cloud_install_offline_hint'] = '如果線上昇級反復失敗或逾時，可改用離線升級：手動把安裝包放到伺服器目錄後繼續。';

// 離線升級（cloud/offline，僅核心程式包）
$_LANG['cloud_offline'] = '離線升級';
$_LANG['cloud_offline_current_version'] = '目前版本';
$_LANG['cloud_offline_step_download'] = '取得升級包';
$_LANG['cloud_offline_step_place'] = '放置升級包';
$_LANG['cloud_offline_step_start'] = '開始升級';
$_LANG['cloud_offline_download_btn'] = '下載升級包';
$_LANG['cloud_offline_download_missing'] = '未提供升級包下載連結，請自行到官網取得對應版本的升級包。';
$_LANG['cloud_offline_official'] = '前往官網';
$_LANG['cloud_offline_dir_label'] = '放置目錄（站內相對路徑）';
$_LANG['cloud_offline_name_hint'] = '檔名隨意：包名（去掉 .zip）就是升級識別；必須是官方核心升級包（壓縮包內含 _update/version.php）。';
$_LANG['cloud_offline_copy'] = '複製';
$_LANG['cloud_offline_copy_ok'] = '已複製';
$_LANG['cloud_offline_refresh'] = '重新檢測';
$_LANG['cloud_offline_empty'] = '目標目錄內還沒有升級包，上傳後點擊「重新檢測」。';
$_LANG['cloud_offline_col_package'] = '升級包';
$_LANG['cloud_offline_col_status'] = '狀態';
$_LANG['cloud_offline_pkg_version'] = '包內版本';
$_LANG['cloud_offline_version_newer'] = '可升級';
$_LANG['cloud_offline_version_same'] = '與目前版本相同（可用於重跑失敗的升級）';
$_LANG['cloud_offline_version_older'] = '低於目前版本，已禁止降級';
$_LANG['cloud_offline_version_unknown'] = '無法識別包內版本，未校驗降級';
$_LANG['cloud_offline_not_core'] = '非核心升級包，不可用於本頁';
$_LANG['cloud_offline_invalid_zip'] = '不是有效的 ZIP（可能上傳未完成或已損壞）';
$_LANG['cloud_offline_start'] = '開始升級';
$_LANG['cloud_offline_step_verify'] = '正在校驗本機安裝包…';
$_LANG['cloud_offline_skip_auth'] = '離線模式：使用本機升級包，跳過雲端授權校驗。';
$_LANG['cloud_offline_zip_missing'] = '未找到本機升級包，請把 zip 放到 storage/install/package/ 後再試。';
$_LANG['cloud_offline_not_core_package'] = '該壓縮包不是核心升級包（缺少 _update/version.php），已中止。';
$_LANG['cloud_offline_downgrade_blocked'] = '目標版本（%s）低於目前版本（%s），已拒絕降級。';
$_LANG['cloud_offline_version_same_log'] = '目標版本與目前版本相同，將按重跑處理。';

// 線上安裝權限矩陣（與 download/install-resolve 的 auth_status 對齊）
$_LANG['cloud_install_login_required'] = '請先設定雲端帳號後再下載安裝。';
$_LANG['cloud_install_login_cloud_account'] = '設定雲端帳號';
$_LANG['cloud_install_not_purchased'] = '該付費擴充尚未購買，請先購買後再安裝。';
$_LANG['cloud_install_buy_extend'] = '購買擴充';
$_LANG['cloud_install_vip_required'] = '該擴充為 VIP 專享，您當前沒有 VIP，請先購買 VIP。';
$_LANG['cloud_install_buy_vip'] = '購買 VIP';
$_LANG['cloud_install_vip_expired'] = '您的 VIP 已過期，請續費後再安裝 VIP 專享擴充。';
$_LANG['cloud_install_renew_vip'] = '續費 VIP';
$_LANG['cloud_install_resolve_unavailable'] = '雲端服務暫時不可用，請稍後重試。';

// 升級
$_LANG['cloud_update'] = '系統更新';
$_LANG['cloud_update_0'] = '更新 ';
$_LANG['cloud_update_next'] = '即將更新下一個模組';
$_LANG['cloud_update_theme'] = '即將更新下一個模板';
$_LANG['cloud_update_plugin'] = '即將更新下一個插件';
$_LANG['cloud_close_update'] = '關閉升級提示';
$_LANG['cloud_close_update_confirm'] = '關閉後將不再自動檢查更新，側欄不再顯示更新角標；系統更新頁面仍可正常訪問與查看更新，確定關閉嗎？';
$_LANG['cloud_close_update_success'] = '已關閉升級提示';
$_LANG['cloud_open_update'] = '開啟升級提示';
$_LANG['cloud_open_update_success'] = '已開啟升級提示';
$_LANG['cloud_update_closed_cue'] = '升級提示已關閉：系統不會自動檢查更新，側欄不顯示更新角標。';
$_LANG['cloud_update_closed_manage_cue'] = '點擊標題旁「開啟升級提示」可恢復。';

// 升級風險提示（更新主頁與離線升級頁的頁頭提示行共用）
$_LANG['cloud_upgrade_backup_tips'] = '升級有風險，建議升級前先做一次資料庫備份，';
$_LANG['cloud_upgrade_backup_btn'] = '立即備份資料庫';
$_LANG['cloud_upgrade_snapshot_tips'] = '，同時系統會自動建立還原點，若升級後發現異常，可由還原點恢復到升級前的狀態。';

// 雲端帳戶設定
$_LANG['cloud_account_title'] = 'Dou雲端帳戶';
$_LANG['cloud_account'] = '設定雲端帳戶';
$_LANG['cloud_account_cue'] = '您的雲端帳戶沒有設定，或者設定不正確，請檢查';
$_LANG['cloud_account_intro'] = '設定雲端帳戶後，可使用線上安裝模組、模板等雲端服務功能';
$_LANG['cloud_account_user'] = '雲端帳戶使用者名稱';
$_LANG['cloud_account_password'] = '雲端帳戶密碼';
$_LANG['cloud_account_success'] = '設定雲端帳戶成功';
$_LANG['cloud_account_register'] = '立即註冊';
$_LANG['cloud_account_register_0'] = '沒有帳戶？';
$_LANG['cloud_account_seted'] = '已經設定雲端帳戶';
$_LANG['cloud_account_reset'] = '重新設定';
$_LANG['cloud_account_user_wrong'] = '雲端帳戶使用者名稱應為郵箱或手機號，您輸入格式不正確或者為空';
$_LANG['cloud_account_wrong'] = '雲端帳戶使用者名稱或密碼輸入不正確';
$_LANG['cloud_account_clean'] = '清空雲端帳戶';
$_LANG['cloud_account_clean_success'] = '清空雲端帳戶成功';

// 去版權
$_LANG['cloud_copyright'] = '去版權';
$_LANG['cloud_copyright_success'] = '前台版權去除成功！';
$_LANG['cloud_copyright_no_vip'] = '該帳號或者該網域名稱沒有開通VIP會員！';

// 雲端擴充列表（inc/cloud_extend_list.tpl）
$_LANG['cloud_extend_filter_all'] = '全部';
$_LANG['cloud_extend_filter_free_theme'] = '免費模板';
$_LANG['cloud_extend_price_label'] = '費用：';
$_LANG['cloud_extend_author_label'] = '作者：';
$_LANG['cloud_extend_need_module_label'] = '支援模組：';
$_LANG['cloud_extend_preview_theme'] = '預覽模板';
$_LANG['cloud_extend_download_count'] = '下載量：';
$_LANG['cloud_extend_miniprogram_badge'] = '適配小程式';
$_LANG['cloud_extend_state_installed'] = '已安裝';
$_LANG['cloud_extend_state_install'] = '未安裝';
$_LANG['cloud_extend_update_time_label'] = '更新時間：';
$_LANG['cloud_extend_min_version_label'] = '最低版本要求：';
$_LANG['cloud_extend_detail'] = '詳細資訊';

// 樣板安裝確認彈窗（cloud_extend_action.tpl 中 theme 的安裝按鈕）
$_LANG['cloud_theme_install_popup_title'] = '安裝提示';
$_LANG['cloud_theme_install_popup_text'] = '樣板名稱：{theme}；支援模組：{modules}';
$_LANG['cloud_theme_install_popup_no_module'] = '無';

// 升級還原點（T7：unzip 與 apply 之間的快照步驟）
$_LANG['cloud_snapshot_ing'] = '正在建立升級還原點…';
$_LANG['cloud_snapshot_begin'] = '開始建立升級還原點（升級失敗時用於還原）…';
$_LANG['cloud_snapshot_done'] = '升級還原點已建立：d%';
$_LANG['cloud_snapshot_engine_missing'] = '還原點引擎缺失（core/service/upgrade 未隨包更新），無法建立升級還原點，升級已中止';
$_LANG['cloud_snapshot_restored'] = '本次更新失敗，已從升級還原點自動還原：檔案與資料庫均恢復為更新前狀態';
$_LANG['cloud_snapshot_restore_failed'] = '本次更新失敗，自動還原未完成：d%；請在「設定 - 系統更新 - 升級還原點」頁繼續或手動恢復';
$_LANG['cloud_snapshot_restore_pending'] = '本次更新失敗，自動還原逾時；請在「設定 - 系統更新 - 升級還原點」頁繼續恢復';

// 完成態安全提示與進行中秒表（cloud/install）
$_LANG['cloud_finish_note_system'] = '提示：升級前已自動建立還原點（含站點檔案與資料庫）；若升級後發現異常，可將站點恢復到升級前的狀態：';
$_LANG['cloud_finish_note_module'] = '提示：更新前已自動建立還原點（含本次涉及的檔案與資料庫）；若更新後發現異常，可將模組恢復到更新前的狀態：';
$_LANG['cloud_finish_note_theme'] = '提示：更新前已自動建立還原點（含樣板檔案）；若更新後發現異常，可將樣板恢復到更新前的狀態：';
$_LANG['cloud_finish_note_plugin'] = '提示：更新前已自動建立還原點（含外掛檔案）；若更新後發現異常，可將外掛恢復到更新前的狀態：';
$_LANG['cloud_finish_note_view'] = '檢視還原點';
$_LANG['cloud_step_elapsed'] = '已用時 d% 秒';
