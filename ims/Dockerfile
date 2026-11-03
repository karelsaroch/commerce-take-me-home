FROM node:26-alpine

WORKDIR /app
COPY server.mjs customers.json ./

USER node
EXPOSE 8100

HEALTHCHECK --interval=5s --timeout=3s --start-period=5s --retries=10 \
    CMD wget -qO- http://127.0.0.1:8100/health >/dev/null || exit 1

CMD ["node", "server.mjs"]
