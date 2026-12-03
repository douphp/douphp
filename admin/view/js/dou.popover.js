/**
 * dou.popover — 后台富内容气泡（基于 dou.tooltip.create 浮层基座）
 *
 * 与 Tooltip 的关系参考 Bootstrap / Ant Design：共用定位、翻转、箭头与收起逻辑，
 * 本文件只扩展标题/正文/HTML、点击开合、常驻与点击外部收起。
 *
 * 声明式：
 *   <i data-dou-toggle="popover" data-title="标题" data-content="说明"
 *      data-placement="top|right|bottom|left" data-html="1"></i>
 * 编程式：
 *   douPopover.show($trigger, {title, content, placement, html});
 *   douPopover.hide() / toggle($trigger, options) / destroy()
 *
 * 单例浮层挂 body + fixed 定位，同一时间只显示一个；点击外部、Esc、滚动或缩放时收起。
 */
(function (global, $) {
  "use strict";

  if (!global.dou || !global.dou.tooltip || typeof global.dou.tooltip.create !== "function") {
    return;
  }

  var placements = ["top", "right", "bottom", "left"];
  var currentTrigger = null;

  var popover = global.dou.tooltip.create({
    id: "dou-popover",
    className: "dou-popover",
    template:
      '<span class="dou-popover-arrow"></span>' +
      '<div class="dou-popover-title"></div>' +
      '<div class="dou-popover-content"></div>',
    arrowSelector: ".dou-popover-arrow",
    placementPrefix: "dou-popover-",
    duration: 0,
    render: function ($layer, payload, options) {
      var $title = $layer.find(".dou-popover-title");
      var $content = $layer.find(".dou-popover-content");
      $title.text(payload.title || "").toggle(!!payload.title);
      if (options.html) {
        $content.html(payload.content);
      } else {
        $content.text(payload.content);
      }
    },
    onHide: function () {
      currentTrigger = null;
    },
  });

  // 声明式触发器的取值；data-html="1" 时正文按 HTML 渲染
  function readOptions($trigger) {
    var placement = $trigger.attr("data-placement") || "top";
    if ($.inArray(placement, placements) === -1) {
      placement = "top";
    }
    return {
      title: $trigger.attr("data-title") || "",
      content: $trigger.attr("data-content") || "",
      placement: placement,
      html: $trigger.attr("data-html") === "1",
    };
  }

  function show($trigger, options) {
    if (!$trigger || !$trigger.length) {
      return;
    }

    var opts = options || readOptions($trigger);
    if (!opts.content) {
      hide();
      return;
    }

    var shown = popover.show($trigger, opts, {
      placement: opts.placement || "top",
      html: !!opts.html,
      duration: 0,
    });
    if (shown) {
      currentTrigger = $trigger;
    }
  }

  function hide() {
    popover.hide();
  }

  function toggle($trigger, options) {
    if (currentTrigger && $trigger && currentTrigger[0] === $trigger[0] && popover.isOpen()) {
      hide();
      return;
    }
    show($trigger, options);
  }

  function destroy() {
    currentTrigger = null;
    popover.destroy();
  }

  // 声明式：点击触发器开合
  $(document).on("click", '[data-dou-toggle="popover"]', function (e) {
    e.preventDefault();
    toggle($(this));
  });

  // 点击浮层与触发器之外的区域收起；触发器自身的点击已由上面的委托处理过
  $(document).on("click", function (e) {
    if (!currentTrigger) {
      return;
    }
    var target = e.target;
    if (popover.contains(target)) {
      return;
    }
    if (currentTrigger[0] === target || $.contains(currentTrigger[0], target)) {
      return;
    }
    hide();
  });

  global.douPopover = {
    show: show,
    hide: hide,
    toggle: toggle,
    destroy: destroy,
  };
})(window, jQuery);
