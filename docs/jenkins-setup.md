# Setup Jenkins KerjaYuk

* Jenkins berjalan di Docker (image jenkins/jenkins:lts-jdk17 + Docker CLI), port 8080.
* Job kerjayuk-pipeline: Pipeline script from SCM, branch */main, Script Path Jenkinsfile.
* Trigger: GitHub hook trigger for GITScm polling (webhook Ngrok ke /github-webhook/).
* Credentials (tanpa nilai di repo): dockerhub-credentials (username + token) dan kerjayuk-env (secret file .env).
* Stage: Checkout, Test, Build Image, Push Image, Deploy, Smoke Test.
* Tag image: nomor build dan latest.