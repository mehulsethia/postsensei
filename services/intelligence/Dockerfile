# PostSensei Intelligence service (Brand Brain, context, AI gateway).
#
#   docker build -t postsensei-intelligence services/intelligence
#
# Node runs the TypeScript sources directly (type stripping), so there is no build step.
# The container runs as the unprivileged `node` user. Configuration comes from the
# environment (src/config.ts); nothing secret is baked in.

FROM node:26-alpine

ENV NODE_ENV=production

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci --omit=dev --no-audit --no-fund && npm cache clean --force

COPY src ./src
COPY contracts ./contracts
COPY migrations ./migrations
COPY db ./db

USER node

EXPOSE 4100

CMD ["node", "src/server.ts"]
