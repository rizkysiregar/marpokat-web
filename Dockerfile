# Plain Dockerfile syntax only: the Jenkins agent builds with the legacy builder.
# Stages: deps (pnpm install) -> test (lint, format, types, unit tests)
#         deps -> build-portal -> portal (nginx, what runs)
#         deps -> build-admin  -> admin  (nginx, what runs)
#   docker build --target test   -t marpokat-web-test .  && docker run --rm marpokat-web-test
#   docker build --target portal -t marpokat-portal .
#   docker build --target admin  -t marpokat-admin .
FROM docker.io/library/node:24-alpine AS deps
RUN corepack enable && corepack prepare pnpm@10.15.1 --activate
WORKDIR /repo
# the manifests first, so that the install layer is reused until a dependency changes
COPY package.json pnpm-lock.yaml pnpm-workspace.yaml .npmrc ./
COPY apps/portal/package.json apps/portal/
COPY apps/admin/package.json apps/admin/
COPY packages/theme/package.json packages/theme/
COPY packages/console-client/package.json packages/console-client/
RUN pnpm install --frozen-lockfile
COPY . .

FROM deps AS test
ENV CI=true
CMD ["pnpm", "check"]

FROM deps AS build-portal
RUN pnpm --filter @marpokat/portal build \
    && node docker/csp.mjs portal apps/portal/.output/public > /tmp/csp.conf

FROM deps AS build-admin
RUN pnpm --filter @marpokat/admin build \
    && node docker/csp.mjs admin apps/admin/dist > /tmp/csp.conf

FROM docker.io/nginxinc/nginx-unprivileged:1.29-alpine AS portal
LABEL org.opencontainers.image.source="https://github.com/rizkysiregar/marpokat-web" \
      org.opencontainers.image.description="Marpokat portal (static Vue/Nuxt site for the Console API)"
COPY docker/nginx/nginx.conf /etc/nginx/nginx.conf
COPY docker/nginx/headers.conf /etc/nginx/headers.conf
COPY docker/nginx/portal.conf /etc/nginx/conf.d/site.conf
COPY --from=build-portal /tmp/csp.conf /etc/nginx/csp.conf
COPY --from=build-portal /repo/apps/portal/.output/public /usr/share/nginx/html
# the cluster runs it as 10001 with a read-only root filesystem (only /tmp is writable): the files are root's, readable
USER 10001:10001
EXPOSE 8080
ENTRYPOINT []
CMD ["nginx", "-g", "daemon off;"]

FROM docker.io/nginxinc/nginx-unprivileged:1.29-alpine AS admin
LABEL org.opencontainers.image.source="https://github.com/rizkysiregar/marpokat-web" \
      org.opencontainers.image.description="Marpokat admin (static Vue/Quasar app for the Console API)"
COPY docker/nginx/nginx.conf /etc/nginx/nginx.conf
COPY docker/nginx/headers.conf /etc/nginx/headers.conf
COPY docker/nginx/admin.conf /etc/nginx/conf.d/site.conf
COPY --from=build-admin /tmp/csp.conf /etc/nginx/csp.conf
COPY --from=build-admin /repo/apps/admin/dist /usr/share/nginx/html
USER 10001:10001
EXPOSE 8080
ENTRYPOINT []
CMD ["nginx", "-g", "daemon off;"]
