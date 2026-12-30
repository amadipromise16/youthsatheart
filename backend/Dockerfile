FROM node:24-slim

WORKDIR /app

COPY package.json ./
COPY src ./src
COPY tests ./tests

RUN mkdir -p /data && chown -R node:node /app /data

USER node

ENV NODE_ENV=production
ENV PORT=3000
ENV DB_PATH=/data/youthsatheart.sqlite
ENV TRUST_PROXY=true

EXPOSE 3000

CMD ["node", "src/server.mjs"]
