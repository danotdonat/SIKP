# Tahap 1: Build static PWA Vue 3 + Vite
FROM node:22-alpine AS builder

WORKDIR /app
COPY frontend/package.json frontend/package-lock.json ./
RUN npm ci --no-audit --no-fund

COPY frontend/ ./
ENV VITE_API_BASE_URL=/api/v1
RUN npm run build

# Tahap 2: Sajikan PWA + reverse proxy FastCGI /api ke sikp_backend menggunakan nginx:alpine
FROM nginx:alpine

RUN apk add --no-cache openssl

COPY --from=builder /app/dist /usr/share/nginx/html
COPY docker/web/default.conf /etc/nginx/conf.d/default.conf
COPY docker/web/entrypoint.sh /usr/local/bin/sikp-web-entrypoint.sh
RUN chmod +x /usr/local/bin/sikp-web-entrypoint.sh

EXPOSE 80 443

ENTRYPOINT ["/usr/local/bin/sikp-web-entrypoint.sh"]
CMD ["nginx", "-g", "daemon off;"]
