# Realtime Chatbot (WebSocket + AJAX + REST)

This folder contains the dedicated chatbot service and widget.

## Features
- WebSocket for realtime two-way messaging.
- AJAX + REST fallback when WebSocket is disconnected.
- Session-based history endpoint for instant reload.

## Run
1. Open terminal in `chatbot-websocket`
2. Install dependencies:
   `npm install`
3. Start server:
   `npm start`

Server URL: `http://localhost:8090`

## Endpoints
- `GET /api/health`
- `GET /api/messages?sessionId=...`
- `POST /api/messages` with JSON `{ "sessionId": "...", "text": "..." }`
- WebSocket: `ws://localhost:8090/ws?sessionId=...`

## Frontend include
The main pages include:
- `chatbot-websocket/public/chatbot-widget.css`
- `chatbot-websocket/public/chatbot-widget.js`
