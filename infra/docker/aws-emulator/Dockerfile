# No image is published, so this installs AWS's Linux package. See docs/app/local-setup/aws-emulator.md.
FROM public.ecr.aws/amazonlinux/amazonlinux:2023-minimal

ARG TARGETARCH
ARG AWS_EMULATOR_VERSION=latest
# From the AWS Emulator user guide, Getting started > Linux.
ARG SIGNING_KEY_FINGERPRINT=98BCF336A3BE53B734E967C52E5BF49BD940F624

RUN arch="${TARGETARCH:-$(uname -m)}" \
    && case "$arch" in \
         arm64|aarch64) a=aarch64 ;; \
         amd64|x86_64) a=x86_64 ;; \
         *) echo "AWS Emulator has no package for the $arch architecture, only arm64 and amd64" >&2; exit 1 ;; \
       esac \
    && base=https://downloads.aws.com/aws-emulator/packages/aws-emulator/LTS \
    && case "$AWS_EMULATOR_VERSION" in \
         latest) url="$base/latest/aws-emulator-$a.rpm" ;; \
         [0-9]*.[0-9]*.[0-9]*) url="$base/aws-emulator-$AWS_EMULATOR_VERSION-1-$a.rpm" ;; \
         *) echo "AWS_EMULATOR_VERSION must be latest or a release such as 1.0.1230, not $AWS_EMULATOR_VERSION" >&2; \
            exit 1 ;; \
       esac \
    && d="$(mktemp -d)" \
    && if ! curl -fsSLo "$d/package.rpm" "$url"; then \
         echo "Could not download AWS Emulator $AWS_EMULATOR_VERSION from $url. AWS keeps only recent" \
           "releases; $base/versions.json lists them" >&2; \
         exit 1; \
       fi \
    && curl -fsSLo "$d/package.rpm.sig" "$url.sig" \
    && curl -fsSLo "$d/key.asc" https://downloads.aws.com/keys/gpg/current.asc \
    && export GNUPGHOME="$d" \
    && gpg --batch --no-autostart --quiet --import "$d/key.asc" \
    && gpg --batch --no-autostart --status-file "$d/status" --verify "$d/package.rpm.sig" "$d/package.rpm" \
    && if ! grep -q "^\[GNUPG:\] VALIDSIG .* $SIGNING_KEY_FINGERPRINT\$" "$d/status"; then \
         echo "The AWS Emulator package is not signed with AWS's key $SIGNING_KEY_FINGERPRINT" >&2; exit 1; \
       fi \
    && rpm --import "$d/key.asc" \
    && rpm -i --define '_pkgverify_level signature' "$d/package.rpm" \
    && rm -rf "$d" \
    && mkdir -p /home/emulator/.aws/emulator \
    && chown -R 1000:1000 /home/emulator

USER 1000:1000

ENV HOME=/home/emulator
ENV PATH=/opt/aws-emulator/bin:$PATH
ENV EMULATOR_TELEMETRY=off

EXPOSE 9297

HEALTHCHECK --interval=10s --timeout=3s --start-period=5s --retries=3 \
  CMD ["curl", "-sf", "--cacert", "/home/emulator/.aws/emulator/9297/ca.pem", "https://127.0.0.1:9297/__admin/health"]

ENTRYPOINT ["aws-emulator", "-b", "0.0.0.0"]
