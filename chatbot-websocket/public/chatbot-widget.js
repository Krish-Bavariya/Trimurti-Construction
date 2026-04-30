(function () {
  const STORAGE_KEY = "trimurti_realtime_chat_session";
  const API_BASE = "http://localhost:8090/api";
  const WS_BASE = "ws://localhost:8090/ws";

  function getSessionId() {
    let id = localStorage.getItem(STORAGE_KEY);
    if (!id) {
      id = "sess-" + Date.now() + "-" + Math.random().toString(36).slice(2, 10);
      localStorage.setItem(STORAGE_KEY, id);
    }
    return id;
  }

  const sessionId = getSessionId();
  let ws = null;
  let isSocketReady = false;

  function el(tag, className, text) {
    const node = document.createElement(tag);
    if (className) node.className = className;
    if (typeof text === "string") node.textContent = text;
    return node;
  }

  const toggleBtn = el("button", "rt-chat-toggle", "🤖 Realtime Chat");
  const modal = el("div", "rt-chat-modal");
  const header = el("div", "rt-chat-header");
  const titleWrap = el("div");
  titleWrap.innerHTML = "<strong>🤖 Trimurti Assistant</strong><div class='rt-chat-status' id='rt-chat-status'>Connecting...</div>";
  const closeBtn = el("button", "", "✕");
  closeBtn.style.border = "0";
  closeBtn.style.background = "transparent";
  closeBtn.style.color = "#fff";
  closeBtn.style.cursor = "pointer";

  const body = el("div", "rt-chat-body");
  const form = el("form", "rt-chat-form");
  const input = el("input");
  input.placeholder = "Ask about products, prices, delivery...";
  const sendBtn = el("button", "", "Send");
  sendBtn.type = "submit";

  form.append(input, sendBtn);
  header.append(titleWrap, closeBtn);
  modal.append(header, body, form);
  document.body.append(toggleBtn, modal);

  const statusNode = header.querySelector("#rt-chat-status");

  function setStatus(text) {
    statusNode.textContent = text;
  }

  function addMessage(sender, text) {
    const msg = el("div", "rt-msg " + sender, text);
    if (sender === "bot") {
      const face = el("span", "rt-robot-face", "🤖");
      msg.prepend(face);
    }
    body.appendChild(msg);
    body.scrollTop = body.scrollHeight;
  }

  async function loadHistory() {
    try {
      const response = await fetch(`${API_BASE}/messages?sessionId=${encodeURIComponent(sessionId)}`);
      const data = await response.json();
      if (!data.success || !Array.isArray(data.messages)) return;
      body.innerHTML = "";
      if (data.messages.length === 0) {
        addMessage("bot", "Hello! I am online for realtime support.");
        return;
      }
      data.messages.forEach((m) => addMessage(m.sender, m.text));
    } catch (_err) {
      addMessage("bot", "Could not load message history.");
    }
  }

  function connectSocket() {
    ws = new WebSocket(`${WS_BASE}?sessionId=${encodeURIComponent(sessionId)}`);

    ws.onopen = function () {
      isSocketReady = true;
      setStatus("Online via WebSocket");
    };

    ws.onmessage = function (event) {
      const payload = JSON.parse(event.data);
      if (payload.type === "connected" && Array.isArray(payload.history)) {
        body.innerHTML = "";
        if (payload.history.length === 0) {
          addMessage("bot", "Hello! I am online for realtime support.");
        } else {
          payload.history.forEach((m) => addMessage(m.sender, m.text));
        }
      }
      if (payload.type === "bot_message" && payload.message) {
        addMessage("bot", payload.message.text);
      }
    };

    ws.onerror = function () {
      isSocketReady = false;
      setStatus("WebSocket error, switching to REST");
    };

    ws.onclose = function () {
      isSocketReady = false;
      setStatus("Offline realtime, using REST");
    };
  }

  async function sendViaRest(text) {
    const response = await fetch(`${API_BASE}/messages`, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ sessionId, text })
    });
    const data = await response.json();
    if (data.success && data.reply) {
      addMessage("bot", data.reply);
    } else {
      addMessage("bot", "Failed to send message.");
    }
  }

  form.addEventListener("submit", async function (event) {
    event.preventDefault();
    const text = input.value.trim();
    if (!text) return;

    addMessage("user", text);
    input.value = "";

    if (isSocketReady && ws && ws.readyState === WebSocket.OPEN) {
      ws.send(JSON.stringify({ type: "chat", text }));
      return;
    }

    await sendViaRest(text);
  });

  toggleBtn.addEventListener("click", function () {
    modal.classList.add("open");
    input.focus();
  });

  closeBtn.addEventListener("click", function () {
    modal.classList.remove("open");
  });

  loadHistory();
  connectSocket();
})();
