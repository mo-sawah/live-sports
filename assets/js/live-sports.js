/**
 * Live Sports Plugin JavaScript
 * Author: Mohamed Sawah
 * URL: https://sawahsolutions.com
 */

(function ($) {
  "use strict";

  /**
   * Live Sports Main Object
   */
  const LiveSports = {
    /**
     * Initialize
     */
    init: function () {
      this.initAutoRefresh();
      this.initTableInteractions();
    },

    /**
     * Initialize auto-refresh for live scores
     */
    initAutoRefresh: function () {
      const $containers = $(
        '.live-sports-scores-container[data-auto-refresh="1"]'
      );

      if ($containers.length === 0) {
        return;
      }

      $containers.each(function () {
        const $container = $(this);
        const sport = $container.data("sport");
        const refreshInterval = liveSportsAjax.refreshInterval || 120000; // Default 2 minutes

        // Set up periodic refresh
        setInterval(function () {
          LiveSports.refreshScores($container, sport);
        }, refreshInterval);
      });
    },

    /**
     * Refresh live scores via AJAX
     */
    refreshScores: function ($container, sport) {
      // Add loading indicator
      const $matchesList = $container.find(".live-sports-matches-list");

      if ($matchesList.length === 0) {
        return;
      }

      // Show subtle loading state
      $matchesList.css("opacity", "0.6");

      $.ajax({
        url: liveSportsAjax.ajaxurl,
        type: "POST",
        data: {
          action: "live_sports_refresh_scores",
          sport: sport,
          nonce: liveSportsAjax.nonce,
        },
        success: function (response) {
          if (response.success && response.data.html) {
            // Fade out, update, fade in
            $matchesList.fadeOut(200, function () {
              $(this).html(response.data.html).fadeIn(200);
            });
          }
        },
        error: function (xhr, status, error) {
          console.error("Live Sports: Error refreshing scores", error);
        },
        complete: function () {
          $matchesList.css("opacity", "1");
        },
      });
    },

    /**
     * Initialize table interactions
     */
    initTableInteractions: function () {
      // Highlight row on hover
      $(".live-sports-standings-table tbody tr")
        .on("mouseenter", function () {
          $(this).find(".team-name").css("color", "#667eea");
        })
        .on("mouseleave", function () {
          $(this).find(".team-name").css("color", "#1a1a1a");
        });

      // Add tooltips for form indicators
      $(".form-dot").each(function () {
        const $dot = $(this);
        const title = $dot.attr("title");

        if (title) {
          $dot
            .on("mouseenter", function (e) {
              const $tooltip = $(
                '<div class="live-sports-tooltip">' + title + "</div>"
              );
              $("body").append($tooltip);

              const offset = $dot.offset();
              $tooltip.css({
                top: offset.top - 30,
                left:
                  offset.left -
                  $tooltip.outerWidth() / 2 +
                  $dot.outerWidth() / 2,
              });

              $tooltip.fadeIn(150);
            })
            .on("mouseleave", function () {
              $(".live-sports-tooltip").fadeOut(150, function () {
                $(this).remove();
              });
            });
        }
      });
    },

    /**
     * Format date for display
     */
    formatDate: function (dateString) {
      const date = new Date(dateString);
      const options = {
        weekday: "short",
        month: "short",
        day: "numeric",
        hour: "2-digit",
        minute: "2-digit",
      };

      return date.toLocaleDateString("en-US", options);
    },

    /**
     * Scroll to top of widget smoothly
     */
    scrollToWidget: function ($widget) {
      $("html, body").animate(
        {
          scrollTop: $widget.offset().top - 20,
        },
        500
      );
    },
  };

  /**
   * Document ready
   */
  $(document).ready(function () {
    LiveSports.init();
  });

  /**
   * Add custom CSS for tooltips
   */
  if (!$("#live-sports-tooltip-css").length) {
    $("head").append(`
            <style id="live-sports-tooltip-css">
                .live-sports-tooltip {
                    position: absolute;
                    background: rgba(0, 0, 0, 0.9);
                    color: white;
                    padding: 6px 10px;
                    border-radius: 4px;
                    font-size: 11px;
                    white-space: nowrap;
                    z-index: 10000;
                    pointer-events: none;
                    display: none;
                }
                
                .live-sports-tooltip::after {
                    content: '';
                    position: absolute;
                    top: 100%;
                    left: 50%;
                    margin-left: -4px;
                    border: 4px solid transparent;
                    border-top-color: rgba(0, 0, 0, 0.9);
                }
            </style>
        `);
  }
})(jQuery);
