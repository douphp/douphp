/**
 * dou.tooltip — 后台浮层基座 + 轻量文字提示
 *
 * 作为浮层基座（参考 Bootstrap Tooltip / Popover 的关系）：
 *   其他浮层组件可通过 dou.tooltip.create(options) 复用定位、翻转、箭头与收起逻辑，
 *   只需提供自己的模板、渲染函数和触发方式（dou.popover.js 即基于此实现）。
 *
 * 编程式：
 *   dou.tooltip.show(el, '复制成功！');
 *   dou.tooltip.show(el, '说明', { placement: 'bottom', duration: 0 }); // 常驻
 *   dou.tooltip.hide();
 * 声明式（悬停/聚焦显示，移出/失焦隐藏）：
 *   <i class="bi bi-info-circle" data-dou-tooltip="说明文字"></i>
 *
 * 依赖 jQuery；样式见 common.css 的「Tooltip」区块。
 */
(function (global, $) {
  "use strict";

  var GAP = 8; // 气泡与触发元素的间距
  var EDGE = 8; // 与视口边缘的最小安全距离
  var ARROW = 8; // 箭头尺寸，需与各皮肤 CSS 的箭头保持一致
  var DURATION = 1500;
  var placements = ["top", "right", "bottom", "left"];
  var flips = { top: "bottom", bottom: "top", left: "right", right: "left" };

  // 锚点支持 DOM 元素、jQuery 对象与选择器字符串
  function resolveAnchor(anchor) {
    if (!anchor) {
      return null;
    }
    if (anchor.jquery) {
      return anchor[0] || null;
    }
    if (typeof anchor === "string") {
      return document.querySelector(anchor);
    }
    return anchor.nodeType === 1 ? anchor : null;
  }

  function viewport() {
    return {
      w: global.innerWidth || document.documentElement.clientWidth,
      h: global.innerHeight || document.documentElement.clientHeight,
    };
  }

  function clamp(value, min, max) {
    if (max < min) {
      return min;
    }
    return Math.min(Math.max(value, min), max);
  }

  // 按方向计算左上角坐标（触发元素取 getBoundingClientRect，与 fixed 同属视口坐标系）
  function measure(rect, size, placement) {
    var top;
    var left;
    if (placement === "top") {
      top = rect.top - size.h - GAP;
      left = rect.left + rect.width / 2 - size.w / 2;
    } else if (placement === "bottom") {
      top = rect.bottom + GAP;
      left = rect.left + rect.width / 2 - size.w / 2;
    } else if (placement === "left") {
      top = rect.top + rect.height / 2 - size.h / 2;
      left = rect.left - size.w - GAP;
    } else {
      top = rect.top + rect.height / 2 - size.h / 2;
      left = rect.right + GAP;
    }
    return { top: top, left: left };
  }

  // 主轴溢出则翻到对侧；翻转后仍溢出交给 clamp 夹紧
  function resolvePlacement(rect, size, placement, vp) {
    var pos = measure(rect, size, placement);
    var overflow =
      (placement === "top" && pos.top < EDGE) ||
      (placement === "bottom" && pos.top + size.h > vp.h - EDGE) ||
      (placement === "left" && pos.left < EDGE) ||
      (placement === "right" && pos.left + size.w > vp.w - EDGE);

    if (overflow) {
      placement = flips[placement];
      pos = measure(rect, size, placement);
    }
    return { placement: placement, top: pos.top, left: pos.left };
  }

  function validPlacement(placement) {
    return $.inArray(placement, placements) === -1 ? "top" : placement;
  }

  /**
   * 创建浮层实例：负责 DOM、定位、显示/隐藏、aria 与滚动/缩放收起。
   * 内容渲染、触发方式与显示时长由调用方决定。
   *
   * @param {Object} options
   *        id               浮层 DOM id，同时用作 aria-describedby
   *        className        浮层根类名
   *        template         浮层内部 HTML（需包含箭头节点）
   *        arrowSelector    箭头选择器
   *        placementPrefix  方向类前缀（如 dou-tooltip-）
   *        duration         默认消失毫秒数，0 表示常驻
   *        render           内容渲染函数 ($layer, payload, options)
   *        onShow           显示后回调 (anchorEl, payload, options)
   *        onHide           关闭后回调
   * @return {Object} show / hide / destroy / isOpen / getAnchor / contains
   */
  function createInstance(options) {
    var opts = options || {};
    var ns = "douFloat" + String(opts.id || "").replace(/[^A-Za-z0-9]/g, "");
    var $layer = null;
    var $arrow = null;
    var currentAnchor = null;
    var timer = null;

    function ensure() {
      if ($layer) {
        return $layer;
      }
      $layer = $(
        '<div class="' + opts.className + '" id="' + opts.id + '" role="tooltip">' + opts.template + "</div>"
      );
      $arrow = $layer.find(opts.arrowSelector);
      $layer.appendTo(document.body);
      return $layer;
    }

    function position(anchorEl, placement) {
      var rect = anchorEl.getBoundingClientRect();
      var size = { w: $layer.outerWidth(), h: $layer.outerHeight() };
      var vp = viewport();
      var resolved = resolvePlacement(rect, size, placement, vp);

      var top = clamp(resolved.top, EDGE, vp.h - size.h - EDGE);
      var left = clamp(resolved.left, EDGE, vp.w - size.w - EDGE);
      $layer.css({ top: top + "px", left: left + "px" });
      $layer
        .removeClass(
          opts.placementPrefix +
            "top " +
            opts.placementPrefix +
            "right " +
            opts.placementPrefix +
            "bottom " +
            opts.placementPrefix +
            "left"
        )
        .addClass(opts.placementPrefix + resolved.placement);

      // 箭头对准触发元素中心，夹紧避免超出气泡圆角
      if (resolved.placement === "top" || resolved.placement === "bottom") {
        var ax = clamp(rect.left + rect.width / 2 - left - ARROW / 2, 10, size.w - ARROW - 10);
        $arrow.css({ left: ax + "px", top: "", bottom: "" });
      } else {
        var ay = clamp(rect.top + rect.height / 2 - top - ARROW / 2, 10, size.h - ARROW - 10);
        $arrow.css({ top: ay + "px", left: "", right: "" });
      }
    }

    function clearTimer() {
      if (timer) {
        global.clearTimeout(timer);
        timer = null;
      }
    }

    function show(anchor, payload, showOptions) {
      var anchorEl = resolveAnchor(anchor);
      if (!anchorEl) {
        hide();
        return false;
      }

      var showOpts = showOptions || {};
      var placement = validPlacement(showOpts.placement || "top");

      ensure();
      clearTimer();

      if (currentAnchor && currentAnchor !== anchorEl) {
        $(currentAnchor).removeAttr("aria-describedby");
      }
      currentAnchor = anchorEl;

      if (typeof opts.render === "function") {
        opts.render($layer, payload, showOpts);
      }
      // 先显示再测量，保证 display:none / visibility:hidden 的皮肤都能取到宽高
      $layer.addClass("is-open");
      $(anchorEl).attr("aria-describedby", opts.id);
      position(anchorEl, placement);

      var duration = showOpts.duration === undefined ? opts.duration : showOpts.duration;
      if (duration > 0) {
        timer = global.setTimeout(function () {
          hide();
        }, duration);
      }

      if (typeof opts.onShow === "function") {
        opts.onShow(anchorEl, payload, showOpts);
      }
      return true;
    }

    function hide(anchor) {
      if (anchor && currentAnchor !== resolveAnchor(anchor)) {
        return;
      }
      clearTimer();
      if (currentAnchor) {
        $(currentAnchor).removeAttr("aria-describedby");
        currentAnchor = null;
      }
      if ($layer) {
        $layer.removeClass("is-open");
      }
      if (typeof opts.onHide === "function") {
        opts.onHide();
      }
    }

    function destroy() {
      hide();
      if ($layer) {
        $layer.remove();
        $layer = null;
        $arrow = null;
      }
    }

    function isOpen() {
      return !!($layer && $layer.hasClass("is-open"));
    }

    function getAnchor() {
      return currentAnchor;
    }

    function contains(target) {
      return !!($layer && ($layer[0] === target || $.contains($layer[0], target)));
    }

    function onKeydown(e) {
      if (e.key === "Escape" || e.keyCode === 27) {
        hide();
      }
    }

    // 滚动（含内部滚动容器，用捕获阶段）与缩放会改变锚点位置，直接收起避免错位
    function onScroll() {
      hide();
    }

    function onResize() {
      hide();
    }

    $(document).on("keydown." + ns, onKeydown);
    document.addEventListener("scroll", onScroll, true);
    $(global).on("resize." + ns, onResize);

    return {
      show: show,
      hide: hide,
      destroy: destroy,
      isOpen: isOpen,
      getAnchor: getAnchor,
      contains: contains,
    };
  }

  // 轻量文字提示：深色气泡，悬停/聚焦或编程式触发，默认 1.5 秒消失
  var currentMode = "";

  var tooltip = createInstance({
    id: "dou-tooltip",
    className: "dou-tooltip",
    template: '<span class="dou-tooltip-arrow"></span><span class="dou-tooltip-text"></span>',
    arrowSelector: ".dou-tooltip-arrow",
    placementPrefix: "dou-tooltip-",
    duration: DURATION,
    render: function ($layer, message) {
      $layer.find(".dou-tooltip-text").text(message);
    },
    onShow: function (anchorEl, message, options) {
      currentMode = options.mode || "copy";
    },
    onHide: function () {
      currentMode = "";
    },
  });

  // 声明式：悬停/聚焦显示，移出/失焦只收起 hover 模式的提示，避免误伤点击复制后的提示
  $(document).on("mouseenter focusin", "[data-dou-tooltip]", function () {
    var message = $(this).attr("data-dou-tooltip");
    if (message) {
      tooltip.show(this, message, { duration: 0, mode: "hover" });
    }
  });
  $(document).on("mouseleave focusout", "[data-dou-tooltip]", function () {
    if (currentMode === "hover" && tooltip.getAnchor() === this) {
      tooltip.hide();
    }
  });

  global.dou = global.dou || {};
  global.dou.tooltip = {
    show: function (anchor, message, options) {
      if (!message) {
        tooltip.hide();
        return;
      }
      tooltip.show(anchor, message, options);
    },
    hide: function (anchor) {
      tooltip.hide(anchor);
    },
    // 内部扩展点：供 dou.popover.js 等富内容浮层复用
    create: createInstance,
  };
})(window, jQuery);
