FROM node:24.23.0-trixie-slim AS frontend
WORKDIR /frontend
COPY house-frontend/package.json house-frontend/package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY house-frontend/index.html house-frontend/vite.config.js house-frontend/postcss.config.js ./
COPY house-frontend/public public
COPY house-frontend/src src
RUN npm run build

FROM nginx:1.30.8-alpine3.24
COPY docker/production.conf /etc/nginx/conf.d/default.conf
COPY --from=frontend /frontend/dist /srv/www
