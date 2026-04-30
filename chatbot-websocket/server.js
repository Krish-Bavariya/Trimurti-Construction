const http = require("http");
const express = require("express");
const cors = require("cors");
const { WebSocketServer } = require("ws");

const app = express();
const server = http.createServer(app);
const wss = new WebSocketServer({ server, path: "/ws" });

app.use(cors());
app.use(express.json());

const PORT = process.env.CHATBOT_PORT || 8090;
const sessions = new Map();
const clients = new Map();
const feedbackByOrder = new Map();

function getSession(sessionId) {
  if (!sessions.has(sessionId)) {
    sessions.set(sessionId, []);
  }
  return sessions.get(sessionId);
}

function createBotReply(inputText) {
  const text = String(inputText || "").toLowerCase();
  const wantsPrice = text.includes("price") || text.includes("cost") || text.includes("rate") || text.includes("how much");

  if (text.includes("hello") || text.includes("hi") || text.includes("hey")) {
    return "Hello! I am Trimurti realtime assistant. Ask me about products, prices, delivery, payment, or placing an order.";
  }

  if ((text.includes("service") || text.includes("services")) && wantsPrice) {
    return "Service/product rates: Cement ₹380/bag, Sand ₹60/cu ft, Wash Sand ₹80/cu ft, Bricks ₹8/piece, Gravel ₹50/cu ft.";
  }

  if (
    text.includes("product") ||
    text.includes("material") ||
    text.includes("what do you sell") ||
    text.includes("services")
  ) {
    return "We supply Cement, Sand, Wash Sand, Bricks, and Gravel. I can also share pricing and ordering details.";
  }

  if (text.includes("wash sand") && wantsPrice) {
    return "Wash Sand price is ₹80 per cubic foot.";
  }
  if (text.includes("cement") && wantsPrice) {
    return "Cement price is ₹380 per bag.";
  }
  if (text.includes("sand") && !text.includes("wash") && wantsPrice) {
    return "Sand price is ₹60 per cubic foot.";
  }
  if (text.includes("brick") && wantsPrice) {
    return "Bricks price is ₹8 per piece.";
  }
  if (text.includes("gravel") && wantsPrice) {
    return "Gravel price is ₹50 per cubic foot.";
  }
  if (wantsPrice) {
    return "Current prices: Cement ₹380/bag, Sand ₹60/cu ft, Wash Sand ₹80/cu ft, Bricks ₹8/piece, Gravel ₹50/cu ft. Final total depends on quantity and delivery location.";
  }

  if (text.includes("order") || text.includes("buy") || text.includes("purchase") || text.includes("place order")) {
    return "Go to the Order page, add materials and quantities, fill your details, then submit. You can choose Pay Later or Pay Online.";
  }

  if (
    text.includes("delivery") ||
    text.includes("shipping") ||
    text.includes("transport") ||
    text.includes("how long")
  ) {
    return "Yes, delivery is available. Local delivery usually takes 2-5 days. Final timeline depends on stock and your location.";
  }

  if (text.includes("payment") || text.includes("upi") || text.includes("cash") || text.includes("razorpay")) {
    return "Payment options: Cash, UPI, and Online payment (Razorpay when configured).";
  }

  if (text.includes("contact") || text.includes("phone") || text.includes("email") || text.includes("support")) {
    return "Use the Contact page for support details. You can also submit your message there for a callback.";
  }

  if (text.includes("quality") || text.includes("certified") || text.includes("isi")) {
    return "We provide quality-focused materials suitable for construction use. For project-grade specs, contact support with your requirement.";
  }

  if (text.includes("return") || text.includes("refund") || text.includes("replace")) {
    return "For returns or replacements, please contact support quickly with order details so the team can assist.";
  }

  return "I can help with products, prices, order placement, delivery, payment, and contact details. Try: 'What are your prices?'";
}

function pushMessage(sessionId, message) {
  const history = getSession(sessionId);
  history.push({
    ...message,
    timestamp: new Date().toISOString()
  });
}

function sendToClient(sessionId, payload) {
  const socket = clients.get(sessionId);
  if (socket && socket.readyState === socket.OPEN) {
    socket.send(JSON.stringify(payload));
  }
}

app.get("/api/health", (_req, res) => {
  res.json({ success: true, service: "chatbot-websocket", realtime: true });
});

app.get("/api/feedback/:orderId", (req, res) => {
  const orderId = String(req.params.orderId || "").trim();
  if (!orderId) {
    return res.status(400).json({ success: false, message: "orderId is required." });
  }

  const feedback = feedbackByOrder.get(orderId) || null;
  return res.json({ success: true, feedback });
});

app.post("/api/feedback", (req, res) => {
  const orderId = String(req.body.orderId || "").trim();
  const customerName = String(req.body.customerName || "").trim();
  const comments = String(req.body.comments || "").trim();
  const rating = Number(req.body.rating);

  if (!orderId || !customerName || !comments) {
    return res.status(400).json({
      success: false,
      message: "orderId, customerName, and comments are required."
    });
  }

  if (!Number.isInteger(rating) || rating < 1 || rating > 5) {
    return res.status(400).json({
      success: false,
      message: "rating must be an integer from 1 to 5."
    });
  }

  const payload = {
    orderId,
    customerName,
    comments,
    rating,
    createdAt: new Date().toISOString()
  };

  feedbackByOrder.set(orderId, payload);
  return res.json({ success: true, message: "Feedback submitted successfully.", feedback: payload });
});

app.get("/api/messages", (req, res) => {
  const sessionId = String(req.query.sessionId || "").trim();
  if (!sessionId) {
    return res.status(400).json({ success: false, message: "sessionId is required." });
  }
  return res.json({ success: true, messages: getSession(sessionId) });
});

app.post("/api/messages", (req, res) => {
  const sessionId = String(req.body.sessionId || "").trim();
  const text = String(req.body.text || "").trim();
  if (!sessionId || !text) {
    return res.status(400).json({ success: false, message: "sessionId and text are required." });
  }

  const userMessage = { sender: "user", text };
  pushMessage(sessionId, userMessage);

  const botText = createBotReply(text);
  const botMessage = { sender: "bot", text: botText };
  pushMessage(sessionId, botMessage);

  sendToClient(sessionId, { type: "bot_message", message: botMessage });
  return res.json({ success: true, reply: botText, messages: getSession(sessionId) });
});

wss.on("connection", (socket, req) => {
  const fullUrl = new URL(req.url, "http://localhost");
  const sessionId = String(fullUrl.searchParams.get("sessionId") || "").trim();

  if (!sessionId) {
    socket.close(1008, "sessionId missing");
    return;
  }

  clients.set(sessionId, socket);
  socket.send(JSON.stringify({ type: "connected", sessionId, history: getSession(sessionId) }));

  socket.on("message", (raw) => {
    let payload;
    try {
      payload = JSON.parse(raw.toString());
    } catch (_err) {
      socket.send(JSON.stringify({ type: "error", message: "Invalid JSON payload." }));
      return;
    }

    if (payload.type !== "chat" || !payload.text) {
      socket.send(JSON.stringify({ type: "error", message: "Expected { type: 'chat', text }." }));
      return;
    }

    const userText = String(payload.text).trim();
    if (!userText) return;

    const userMessage = { sender: "user", text: userText };
    pushMessage(sessionId, userMessage);

    const botText = createBotReply(userText);
    const botMessage = { sender: "bot", text: botText };
    pushMessage(sessionId, botMessage);

    socket.send(JSON.stringify({ type: "ack", userMessage }));
    socket.send(JSON.stringify({ type: "bot_message", message: botMessage }));
  });

  socket.on("close", () => {
    const active = clients.get(sessionId);
    if (active === socket) {
      clients.delete(sessionId);
    }
  });
});

server.listen(PORT, () => {
  console.log(`Chatbot WebSocket server running on http://localhost:${PORT}`);
});
