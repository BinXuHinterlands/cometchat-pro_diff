console.log("livechat.js is working now");

(function ($) {
  var doLiveChat = function () {
    var isLiveChat = function (url) {
      try {
        var urlParams = new URLSearchParams(new URL(url).search);
        var vimeo_id = urlParams.get("vimeo_id");
        var chatroom_id = urlParams.get("chatroom_id");
        if (vimeo_id && chatroom_id) {
          return true;
        }
      } catch (e) {
        return false;
      }
    };

    var liveChats = Array.from(
      document.querySelectorAll(
        '.activity-item[data-link-url]:not([data-link-url=""]):not([data-live-chat])'
      )
    ).filter(function (activity) {
      var link = activity.getAttribute("data-link-url");
      if (!link) {
        return false;
      }
      return isLiveChat(link);
    });

    liveChats.forEach(function (liveChat) {
      liveChat.setAttribute("data-live-chat", "checked");
      var action = liveChat.querySelector(".activity-meta.action");
      if (!action) {
        return;
      }
      var gerneric_button = document.createElement("div");
      gerneric_button.classList.add("generic-button");
      action.appendChild(gerneric_button);
      gerneric_button.innerHTML =
        '<a class="button acomment-reply bp-primary-action" href="#" role="button"><span>Live Chat</span></a>';
    });
  };

  doLiveChat();

  $(document).on("ajaxComplete", function (event, xhr, settings) {
    if (settings.url.indexOf("admin-ajax.php")) {
      var contentType = xhr.getResponseHeader("Content-Type");
      if (contentType && contentType.indexOf("application/json") !== -1) {
        var responseData = JSON.parse(xhr.responseText);
        if (
          responseData &&
          responseData.hasOwnProperty("feed_url") &&
          responseData.hasOwnProperty("contents")
        ) {
          doLiveChat();
        }
      }
    }
  });
})(jQuery);
