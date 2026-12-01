# syntax=docker/dockerfile:1

FROM node:24-bookworm-slim AS dependencies
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund

FROM dependencies AS build
COPY . .
ARG VITE_GHOSTY_API_URL
ARG VITE_GHOSTY_APP_URL
ARG GHOSTY_APP_VERSION
RUN test -n "$VITE_GHOSTY_API_URL" && test -n "$VITE_GHOSTY_APP_URL" && test -n "$GHOSTY_APP_VERSION" \
    && npm run build

FROM node:24-bookworm-slim AS production-dependencies
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --omit=dev --no-audit --no-fund

FROM node:24-bookworm-slim AS runtime
ENV NODE_ENV=production
ENV PORT=3000
WORKDIR /app
COPY --from=production-dependencies /app/node_modules ./node_modules
COPY --from=build /app/dist ./dist
COPY package.json server.js ./
COPY src ./src

ARG GHOSTY_APP_VERSION
ENV GHOSTY_APP_VERSION=$GHOSTY_APP_VERSION

USER node
EXPOSE 3000
CMD ["node", "server.js", "--prod"]
