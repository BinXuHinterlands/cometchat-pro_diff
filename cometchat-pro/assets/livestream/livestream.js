try {
  (function ($) {
    //live stream function
    function doLiveStream(vimeoId, groupID) {
      var $divElement = $("<div>").addClass("lw_widget_container");
      var $streamContainer = $("<div>").addClass("lw_stream_container");
      var $videoWrapper = $("<div>")
        .addClass("fluid-width-video-wrapper")
        .css("padding-top", "50%");
      var $iframe = $("<iframe>").attr({
        id: "lw_stream_iframe",
        src: (vimeoId + "?autoplay=1&loop=1&autopause=0&muted=0").replace(
          /\s+/g,
          ""
        ),
        frameborder: "0",
        webkitAllowFullScreen: true,
        mozallowfullscreen: true,
        allowFullScreen: true,
        allow: "autoplay; fullscreen",
        muted: true,
      });
      var $cometchatContainer = $("<div>").addClass("lw_cometchat_container");
      var $cometchatDiv = $("<div>").attr("id", "lw_stream_cometchat");

      $videoWrapper.append($iframe);
      $cometchatContainer.append($cometchatDiv);
      $streamContainer.append($videoWrapper, $cometchatContainer);
      $divElement.append($streamContainer);
      if (window.livestreamInit !== undefined) {
        livestreamInit(groupID);
      }
      return $divElement;
    }
    window.doLiveStream = doLiveStream;

    // click event for live videos
    $(document).ready(function () {
      $(".live_vimeo_videos").on("click", ".live", function (event) {
        var target = $(event.target);
        lw_modal(
          doLiveStream(target.attr("data-vimeo"), target.attr("data-chatroom"))
        );
        $("body").addClass("lw-tv-overlay");
        //for public user stream layout
        if (window.livestreamInit == undefined) {
          var lw_stream_iframe = document.getElementById("lw_stream_iframe");
          if (lw_stream_iframe) {
            lw_stream_iframe.onload = function () {
              $(".lw_stream_container .fluid-width-video-wrapper").css(
                "max-width",
                "none"
              );
              //fix layout for mobile
              $(".lw_stream_container .fluid-width-video-wrapper").addClass(
                "public-stream"
              );
            };
          }
        }

        //if is single video and remove ifreame and store it in div container
        // var singelVideo = $("#lw_single_livestream");
        // if (singelVideo.length > 0) {
        //   $("#lw_single_livestream .fluid-width-video-wrapper").each(
        //     function () {
        //       $(this).attr(
        //         "data_iframe",
        //         $(this).children("iframe").attr("src")
        //       );
        //       $(this).empty();
        //     }
        //   );
        //   return;
        // }
        //remove ifreame and store it in div container
        // $(".vimeo_container.live").each(function () {
        //   $(this).attr(
        //     "data_iframe",
        //     $(this).children().children("iframe").attr("src")
        //   );
        //   $(this).empty();
        // });
      });
      $(".watch_with_livechat").on("click", function () {
        $(".single_vimeo_video_left [data-vimeo]").trigger("click");
      });
    });

    //js for download chat history csv
    $(document).ready(function () {
      function getAustraliaTime(time) {
        var melbourneTime = new Date(time).toLocaleString("en-US", {
          timeZone: "Australia/Melbourne",
        });
        var timestamp = new Date(melbourneTime).getTime() / 1000;

        return timestamp;
      }

      // Function to update data-timestart and data-timeend attributes of buttons
      function updateButtonDataAttributes(selectedDate) {
        var time_start = selectedDate + " 00:00:00";
        var time_end = selectedDate + " 23:59:59";
        var time_start_timestamp = getAustraliaTime(time_start);
        var time_end_timestamp = getAustraliaTime(time_end);
        $(".lw_date_container .csv-download-button").each(function () {
          $(this).attr("data-timestart", time_start_timestamp);
          $(this).attr("data-timeend", time_end_timestamp);
        });
      }

      // Initial setup on document ready
      var selected_date = $("#selectedDate").val();
      updateButtonDataAttributes(selected_date);

      // Add onchange function to datepicker
      $("#selectedDate").change(function () {
        var selected_date = $(this).val();
        updateButtonDataAttributes(selected_date);
      });

      // Add click function to download button
      $(".lw_date_container").on("click", ".csv-download-button", function () {
        var time_start = $(this).attr("data-timestart");
        var time_end = $(this).attr("data-timeend");

        if (!time_start || !time_end) {
          return;
        }

        var url =
          "/wp-json/cometchat/chat_history?time_start=" +
          time_start +
          "&time_end=" +
          time_end;

        $("#loader").show();

        // ajax
        $.get(url, function (data) {
          $("#loader").hide();
          data = data.replace(/\\/g, "");
          console.log(data);
          var cleanedUrl = data.replace(/"/g, "");
          var fileName = cleanedUrl.split('/').pop();
          // create download link
          var downloadLink = $("<a>", {
            href: cleanedUrl,
            download: fileName,
            style: "display:none",
          });

          $("body").append(downloadLink);

          downloadLink[0].click();

          downloadLink.remove();
        });
      });
      //hide activities visibility level for non-admin users
      if (true) {
        var vislibilityOptions = $(".whats-new-form-header #whats-new-status");
        vislibilityOptions.addClass("lw-hide");
        $(".media-uploader-footer #bb-media-privacy").addClass("lw-hide");
        $("#bb-document-privacy").addClass("lw-hide");
        $("#bb-media-privacy").addClass("lw-hide");
      }
    });
  })(jQuery);
} catch (error) {
  console.log("error occoured on livechat.js: ", error);
}
