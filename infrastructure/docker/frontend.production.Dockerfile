FROM node:22-alpine@sha256:0a7108bf6c7bf5de370ffb1a3ed6be93d405b43ff159f681a8d18c0e2bc2e402 AS build
WORKDIR /app
COPY frontend/package*.json ./
RUN npm ci --no-audit --no-fund
COPY frontend/ ./
COPY docs/mapping/schemas/ /docs/mapping/schemas/
ARG VITE_SITARA_HIDE_LOGIN_WORKSPACE=false
ARG VITE_SITARA_STAGING_LOGIN_ACCOUNTS=false
RUN VITE_SITARA_HIDE_LOGIN_WORKSPACE="$VITE_SITARA_HIDE_LOGIN_WORKSPACE" \
    VITE_SITARA_STAGING_LOGIN_ACCOUNTS="$VITE_SITARA_STAGING_LOGIN_ACCOUNTS" npm run build

FROM nginxinc/nginx-unprivileged:1.28-alpine@sha256:7377697a821c131a924a7105fafbe7414db4e9fcc77a6f08f776f33f141ec3f8
COPY infrastructure/nginx/frontend-static.conf /etc/nginx/conf.d/default.conf
COPY --from=build /app/dist/ /usr/share/nginx/html/
EXPOSE 5173
