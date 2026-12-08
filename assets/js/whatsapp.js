/**
 * Initialize the international phone input for WhatsApp.
 */
document.addEventListener("DOMContentLoaded", function () {
  const phoneInput = document.querySelector("#esfw-whatsapp-number");

  if (!phoneInput || typeof window.intlTelInput !== "function") {
    return;
  }

  const iti = window.intlTelInput(phoneInput, {
    initialCountry: "in",
    separateDialCode: true,
    autoPlaceholder: "off",
    loadUtils: () => import(esfwWhatsApp.utilsUrl),
  });

  /* Remove intl-tel-input placeholder. */
  phoneInput.placeholder = "";

  setTimeout(function () {
    phoneInput.placeholder = "";
  }, 100);

  if (phoneInput.form) {
    phoneInput.form.addEventListener("submit", function () {
      if (phoneInput.value.trim() !== "") {
        phoneInput.value = iti.getNumber();
      }
    });
  }
});

/**
 * WhatsApp Master Toggle.
 *
 * Shows or hides the WhatsApp settings window and live preview.
 */
jQuery(function ($) {
  function toggleWhatsAppSettings() {
    const isEnabled = $(".esfw-whatsapp-toggle").is(":checked");

    $(".esfw-whatsapp-settings-wrapper").toggle(isEnabled);

    $(".esfw-whatsapp-preview-card").toggle(isEnabled);
  }

  toggleWhatsAppSettings();

  $(document).on("change", ".esfw-whatsapp-toggle", function () {
    toggleWhatsAppSettings();
  });
});

/**
 * WhatsApp Mini Chat Window.
 *
 * Opens/closes the chat and plays the conversation animation.
 */
jQuery(function ($) {
  /* =========================================================
       WhatsApp Conversation Animation
       ========================================================= */

  function startWhatsAppConversation(chatWindow) {
    const messages = chatWindow.find(".esfw-whatsapp-message");

    const typingIndicators = chatWindow.find(".esfw-whatsapp-typing");

    /* Reset conversation */

    messages.removeClass("esfw-whatsapp-message-visible");

    typingIndicators.removeClass("esfw-whatsapp-typing-visible");

    /* Message 1 */

    setTimeout(function () {
      messages.eq(0).addClass("esfw-whatsapp-message-visible");
    }, 300);

    /* Typing indicator 1 */

    setTimeout(function () {
      typingIndicators.eq(0).addClass("esfw-whatsapp-typing-visible");
    }, 1000);

    /* Hide typing 1 + show message 2 */

    setTimeout(function () {
      typingIndicators.eq(0).removeClass("esfw-whatsapp-typing-visible");

      messages.eq(1).addClass("esfw-whatsapp-message-visible");
    }, 2300);

    /* Typing indicator 2 */

    setTimeout(function () {
      typingIndicators.eq(1).addClass("esfw-whatsapp-typing-visible");
    }, 3000);

    /* Hide typing 2 + show message 3 */

    setTimeout(function () {
      typingIndicators.eq(1).removeClass("esfw-whatsapp-typing-visible");

      messages.eq(2).addClass("esfw-whatsapp-message-visible");
    }, 4300);
  }

  /* =========================================================
       Elements
       ========================================================= */

  const whatsappButton = $(".esfw-whatsapp-open-chat");

  const chatWindow = $(".esfw-whatsapp-chat-window");

  const closeChatButton = $(".esfw-whatsapp-close-chat");

  const notificationBubble = $(".esfw-whatsapp-notification-bubble");

  const notificationClose = $(".esfw-whatsapp-notification-close");

  /* =========================================================
       Track Visited Pages
       ========================================================= */

  let visitedPages =
    parseInt(sessionStorage.getItem("esfw_whatsapp_visited_pages"), 10) || 0;

  const currentPage = window.location.href;

  const lastPage = sessionStorage.getItem("esfw_whatsapp_current_page");

  if (currentPage !== lastPage) {
    visitedPages++;

    sessionStorage.setItem("esfw_whatsapp_visited_pages", visitedPages);

    sessionStorage.setItem("esfw_whatsapp_current_page", currentPage);
  }

  /* =========================================================
       Open / Close Mini Chat
       ========================================================= */

  $(document).on("click", ".esfw-whatsapp-open-chat", function (event) {
    event.preventDefault();

    const currentChatWindow = $(".esfw-whatsapp-chat-window");

    /*
     * Always hide notification bubble
     * when floating WhatsApp button is clicked.
     */

    notificationBubble.removeClass("esfw-notification-show");

    /*
     * If chat is already open,
     * close it.
     */

    if (currentChatWindow.hasClass("esfw-whatsapp-chat-active")) {
      currentChatWindow.removeClass("esfw-whatsapp-chat-active");

      currentChatWindow.attr("aria-hidden", "true");

      return;
    }

    /*
     * Otherwise open chat.
     */

    currentChatWindow.addClass("esfw-whatsapp-chat-active");

    currentChatWindow.attr("aria-hidden", "false");

    /*
     * Start conversation animation.
     */

    startWhatsAppConversation(currentChatWindow);
  });

  /* =========================================================
       Close Mini Chat
       ========================================================= */

  $(document).on("click", ".esfw-whatsapp-close-chat", function (event) {
    event.preventDefault();

    const currentChatWindow = $(".esfw-whatsapp-chat-window");

    currentChatWindow.removeClass("esfw-whatsapp-chat-active");

    currentChatWindow.attr("aria-hidden", "true");
  });

  /* =========================================================
       Auto Open Chat
       ========================================================= */

  const autoOpenChat = $(".esfw-whatsapp-chat-window");

  const minimumPages = parseInt(autoOpenChat.attr("data-min-pages"), 10) || 1;

  /*
   * Check whether Auto Open has already
   * happened during this browser session.
   */
  const autoOpenAlreadyShown =
    sessionStorage.getItem("esfw_whatsapp_auto_open_shown") === "yes";

  if (
    autoOpenChat.length &&
    autoOpenChat.attr("data-auto-open") === "yes" &&
    visitedPages >= minimumPages &&
    !autoOpenAlreadyShown
  ) {
    const delay = parseInt(autoOpenChat.data("auto-open-delay"), 10) || 5;

    setTimeout(function () {
      /*
       * Only open if chat is not already open.
       */

      if (!autoOpenChat.hasClass("esfw-whatsapp-chat-active")) {
        autoOpenChat.addClass("esfw-whatsapp-chat-active");

        autoOpenChat.attr("aria-hidden", "false");

        sessionStorage.setItem("esfw_whatsapp_auto_open_shown", "yes");

        /*
         * Make sure notification bubble
         * is hidden when Auto Open happens.
         */

        notificationBubble.removeClass("esfw-notification-show");

        /*
         * Start conversation.
         */

        startWhatsAppConversation(autoOpenChat);
      }
    }, delay * 1000);
  }

  /* =========================================================
       Notification Bubble
       ========================================================= */

  function showNotificationBubble() {
    if (!notificationBubble.length) {
      return;
    }

    /*
     * Auto Open ON:
     * Notification Bubble must NOT appear.
     */

    const autoOpen = chatWindow.attr("data-auto-open");

    if (autoOpen === "yes") {
      return;
    }

    /*
     * Chat already open:
     * Notification Bubble must NOT appear.
     */

    if (chatWindow.hasClass("esfw-whatsapp-chat-active")) {
      return;
    }

    /*
     * Show notification.
     */

    notificationBubble.addClass("esfw-notification-show");
  }

  /* =========================================================
       Notification Display Delay
       ========================================================= */

  if (notificationBubble.length) {
    const notificationDelay =
      parseInt(notificationBubble.attr("data-notification-delay"), 10) || 0;

    setTimeout(function () {
      showNotificationBubble();
    }, notificationDelay * 1000);
  }

  /* =========================================================
       Close Notification Bubble
       ========================================================= */

  notificationClose.on("click", function (event) {
    event.preventDefault();

    event.stopPropagation();

    notificationBubble.removeClass("esfw-notification-show");
  });

  /* =========================================================
       Open Actual WhatsApp
       ========================================================= */

  $(document).on("click", ".esfw-whatsapp-open-chat-button", function (event) {
    event.preventDefault();

    const number = $(this).data("whatsapp-number");

    const message = $(this).data("whatsapp-message");

    const optinCheckbox = $(".esfw-whatsapp-optin-checkbox");

    /*
     * Check consent.
     */

    if (optinCheckbox.length && !optinCheckbox.is(":checked")) {
      alert("Please agree to the consent before continuing.");

      return;
    }

    /*
     * Stop if phone number is missing.
     */

    if (!number) {
      return;
    }

    /*
     * Create WhatsApp URL.
     */

    const whatsappUrl =
      "https://wa.me/" + number + "?text=" + encodeURIComponent(message || "");

    /*
     * Open WhatsApp.
     */

    window.open(whatsappUrl, "_blank", "noopener,noreferrer");
  });
});

/**
 * WhatsApp Message Parameters.
 *
 * Inserts the selected parameter into the default message textarea.
 */
jQuery(function ($) {
  $(document).on(
    "mousedown",
    ".esfw-whatsapp-default-variable",
    function (event) {
      const parameter = $(this).data("parameter");

      const textarea = $("#esfw-whatsapp-default-message");

      if (!textarea.length || !parameter) {
        return;
      }

      const start = textarea[0].selectionStart;

      const end = textarea[0].selectionEnd;

      const currentValue = textarea.val();

      textarea.val(
        currentValue.substring(0, start) +
          parameter +
          currentValue.substring(end),
      );

      textarea[0].focus();

      const newCursorPosition = start + parameter.length;

      textarea[0].setSelectionRange(newCursorPosition, newCursorPosition);
    },
  );
});

/**
 * WhatsApp Message Variables.
 *
 * Inserts the selected variable into the chat message textarea.
 */
jQuery(function ($) {
  $(document).on("mousedown", ".esfw-whatsapp-variable", function (event) {
    event.preventDefault();

    const parameter = $(this).data("parameter");

    const textarea = $("#esfw-whatsapp-chat-message");

    if (!textarea.length || !parameter) {
      return;
    }

    const field = textarea[0];

    const currentValue = field.value;

    const start = field.selectionStart;

    const end = field.selectionEnd;

    field.value =
      currentValue.substring(0, start) +
      parameter +
      currentValue.substring(end);

    field.focus();

    const cursorPosition = start + parameter.length;

    field.setSelectionRange(cursorPosition, cursorPosition);

    $(field).trigger("input").trigger("change");
  });
});

/**
 * Show or hide notification settings based on
 * the Notification Bubble toggle.
 *
 * Admin settings only.
 */
jQuery(document).ready(function ($) {
  const notificationToggle = $(
    'input[name="esfw_whatsapp_notification_bubble"]',
  );

  function toggleNotificationSettings() {
    if (notificationToggle.is(":checked")) {
      $(".esfw-notification-setting").addClass("esfw-notification-visible");
    } else {
      $(".esfw-notification-setting").removeClass("esfw-notification-visible");
    }
  }

  /* Page load */

  toggleNotificationSettings();

  /* Toggle change */

  notificationToggle.on("change", function () {
    toggleNotificationSettings();
  });
});

/**
 * Auto Open toggle controls
 * the Auto Open Delay field.
 *
 * Admin settings only.
 */
jQuery(document).ready(function ($) {
  const autoOpenToggle = $('input[name="esfw_whatsapp_auto_open"]');

  function toggleAutoOpenSettings() {
    if (autoOpenToggle.is(":checked")) {
      $(".esfw-auto-open-setting").addClass("esfw-auto-open-visible");
    } else {
      $(".esfw-auto-open-setting").removeClass("esfw-auto-open-visible");
    }
  }

  /* Page load */

  toggleAutoOpenSettings();

  /* Toggle change */

  autoOpenToggle.on("change", function () {
    toggleAutoOpenSettings();
  });
});
/**
 * Floating WhatsApp Button Toggle.
 *
 * Shows or hides the floating button settings.
 */
jQuery(document).ready(function ($) {
  const floatingButtonToggle = $(
    '#whatsapp-general-settings input[name="esfw_whatsapp_floating_button"]',
  );

  function toggleFloatingButtonSettings() {
    if (floatingButtonToggle.is(":checked")) {
      $("#whatsapp-general-settings .esfw-whatsapp-general-settings").show();
    } else {
      $("#whatsapp-general-settings .esfw-whatsapp-general-settings").hide();
    }
  }

  /* Page load */

  toggleFloatingButtonSettings();

  /* Toggle change */

  floatingButtonToggle.on("change", function () {
    toggleFloatingButtonSettings();
  });
});
/**
 * Chat Window Toggle.
 *
 * Shows or hides Chat Window settings in admin.
 */
jQuery(document).ready(function ($) {
  const chatWindowToggle = $('input[name="esfw_whatsapp_chat_window"]');

  function toggleChatWindowSettings() {
    $(".esfw-whatsapp-chat-window-settings").toggle(
      chatWindowToggle.is(":checked"),
    );
  }

  /* Page load */

  toggleChatWindowSettings();

  /* Toggle change */

  chatWindowToggle.on("change", function () {
    toggleChatWindowSettings();
  });
});

/**
 * User Approval toggle controls
 * the Opt-in Text field.
 *
 * Admin settings only.
 */
jQuery(document).ready(function ($) {
  const userApprovalToggle = $('input[name="esfw_whatsapp_require_approval"]');

  function toggleOptInSettings() {
    if (userApprovalToggle.is(":checked")) {
      $(".esfw-optin-setting").show();
    } else {
      $(".esfw-optin-setting").hide();
    }
  }

  /* Page load */

  toggleOptInSettings();

  /* Toggle change */

  userApprovalToggle.on("change", function () {
    toggleOptInSettings();
  });
});
