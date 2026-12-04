pipeline {
  agent any
  options { disableConcurrentBuilds() }
  environment {
    IMAGE      = 'lovielova/kerjayuk'
    TAG        = "${env.BUILD_NUMBER}"
    HEALTH_URL = 'http://host.docker.internal:8081/health'
  }
  stages {
    stage('Checkout') {
      steps { checkout scm }
    }
    stage('Test') {
      steps { sh 'docker build --target test -t $IMAGE:test .' }
    }
    stage('Build Image') {
      steps { sh 'docker build -t $IMAGE:$TAG -t $IMAGE:latest .' }
    }
    stage('Push Image') {
      steps {
        withCredentials([usernamePassword(credentialsId: 'dockerhub-credentials',
                         usernameVariable: 'DH_USER', passwordVariable: 'DH_PASS')]) {
          sh 'echo $DH_PASS | docker login -u $DH_USER --password-stdin'
          sh 'docker push $IMAGE:$TAG && docker push $IMAGE:latest'
        }
      }
    }
    stage('Deploy') {
      steps {
        withCredentials([file(credentialsId: 'kerjayuk-env', variable: 'ENV_FILE')]) {
          sh 'cp "$ENV_FILE" .env'
          sh 'docker compose pull app'
          sh 'docker compose up -d --build --remove-orphans'
        }
      }
    }
    stage('Smoke Test') {
      steps {
        sh '''
          for i in $(seq 1 12); do
            code=$(curl -s -o /dev/null -w "%{http_code}" $HEALTH_URL || true)
            echo "percobaan $i: HTTP $code"
            [ "$code" = "200" ] && exit 0
            sleep 5
          done
          echo "Smoke test gagal: /health tidak 200"
          exit 1
        '''
      }
    }
  }
  post {
    success { echo "SUKSES: build #${env.BUILD_NUMBER} ter-deploy sebagai ${env.IMAGE}:${env.TAG}" }
    failure { echo "GAGAL: build #${env.BUILD_NUMBER} berhenti di stage yang merah, cek console log" }
    always  { sh 'docker logout || true; rm -f .env' }
  }
}
