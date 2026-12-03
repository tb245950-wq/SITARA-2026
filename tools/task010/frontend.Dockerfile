FROM node:22-alpine@sha256:0a7108bf6c7bf5de370ffb1a3ed6be93d405b43ff159f681a8d18c0e2bc2e402
WORKDIR /app
RUN chown node:node /app
USER node
COPY --chown=node:node frontend/package*.json ./
RUN npm ci --no-audit --no-fund
COPY --chown=node:node frontend/ ./
COPY --chown=node:node docs/mapping/schemas/ /docs/mapping/schemas/
RUN test -f src/router.ts && test -f task006/Admin.vue && test -f task007/routes.ts \
    && node -e "const v=process.versions.node.split('.').map(Number); if (v[0] !== 22 || v[1] < 18) process.exit(1)" \
    && node -e "if (!require('node:fs').readFileSync('src/router.ts', 'utf8').includes('...adminRoutes')) process.exit(1)" \
    && npm run build
EXPOSE 5173
CMD ["npm", "run", "dev", "--", "--host", "0.0.0.0"]
