/**
 * dou.copy — 后台统一复制组件（复制文本 + 就地 tooltip 提示）
 *
 * 声明式：
 *   <input type="text" class="input" readonly data-dou-copy />            // 复制自身 value
 *   <em class="copy-tag" data-dou-copy>文本</em>                          // 属性留空：复制元素文本
 *   <a href="javascript:;" data-dou-copy="文本" data-dou-copy-tip="已复制">复制</a>
 * 编程式：
 *   dou.copy(text, anchor, function (ok) { ... });
 *
 * 依赖 dou.tooltip；样式见 common.css 的「Tooltip」区块。
 */
(function (global, $) {
  "use strict";

  // 兼容方案：临时 textarea + execCommand，返回实际复制结果
  function fallback(text, done) {
    var $tmp = $("<textarea readonly></textarea>")
      .val(text)
      .css({ position: "fixed", top: "-1000px", left: "-1000px" })
      .appendTo("body");
    var ok = false;
    try {
      $tmp[0].select();
      ok = global.document.execCommand("copy");
    } catch (e) {
      ok = false;
    }
    $tmp.remove();
    done(ok);
  }

  function write(text, done) {
    if (global.navigator && global.navigator.clipboard && global.navigator.clipboard.writeText) {
      global.navigator.clipboard.writeText(text).then(
        function () {
          done(true);
        },
        function () {
          fallback(text, done);
        }
      );
      return;
    }
    fallback(text, done);
  }

  function tipText(anchor) {
    var tip = $(anchor).attr("data-dou-copy-tip");
    if (tip) {
      return tip;
    }
    return typeof global.lang === "function" ? global.lang("copy_success", "复制成功！") : "复制成功！";
  }

  function copy(text, anchor, done) {
    text = String(text == null ? "" : text);
    if (!text) {
      if (typeof done === "function") {
        done(false);
      }
      return;
    }

    write(text, function (ok) {
      if (ok && anchor && global.dou && global.dou.tooltip) {
        global.dou.tooltip.show(anchor, tipText(anchor));
      }
      if (typeof done === "function") {
        done(ok);
      }
    });
  }

  // 声明式：[data-dou-copy] 点击复制；属性值为空时取自身 value 或文本
  $(document).on("click", "[data-dou-copy]", function (e) {
    if (this.tagName === "A") {
      e.preventDefault();
    }
    var text = $(this).attr("data-dou-copy");
    if (!text) {
      if (this.tagName === "INPUT" || this.tagName === "TEXTAREA") {
        text = this.value;
      } else {
        text = $.trim($(this).text());
      }
    }
    if (!text) {
      return;
    }
    copy(text, this);
  });

  global.dou = global.dou || {};
  global.dou.copy = copy;
})(window, jQuery);
