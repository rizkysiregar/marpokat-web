// Pipeline of the Marpokat website (Laravel, frontend only). Its own repo, so every push to the branch is a build.
// Same shape as the other services: test, build and push to GHCR, then point apps/marpokat-web-dev at the new tag.
// Prod (apps/marpokat-web) is never written here: it is promoted by pull request.
pipeline {
    agent any

    options {
        timestamps()
        disableConcurrentBuilds()
        skipDefaultCheckout(true)
    }

    environment {
        IMAGE_REGISTRY = 'ghcr.io'
        IMAGE_NAME = 'ghcr.io/rizkysiregar/marpokat-web'
        IMAGE_PLATFORM = 'linux/amd64'
        GITOPS_REPOSITORY = 'https://github.com/rizkysiregar/homelabs-gitops.git'
        GITOPS_BRANCH = 'main'
        GITOPS_MANIFEST = 'apps/marpokat-web-dev/kustomization.yaml'
        YQ_IMAGE = 'mikefarah/yq:4.45.4'
    }

    stages {
        stage('Checkout') {
            steps {
                checkout scm
                sh 'git clean -ffdx'
                script {
                    env.IMAGE_TAG = sh(
                        script: 'git rev-parse --short=12 HEAD',
                        returnStdout: true
                    ).trim()
                }
                echo "Preparing image ${IMAGE_NAME}:${IMAGE_TAG}"
            }
        }

        stage('Test') {
            steps {
                // the `test` stage of the Dockerfile installs the dev dependencies and runs php artisan test
                sh '''
                    docker build --platform "$IMAGE_PLATFORM" --target test --tag "marpokat-web-test:$IMAGE_TAG" .
                    docker run --rm "marpokat-web-test:$IMAGE_TAG"
                '''
            }
        }

        stage('Build and Push Image') {
            steps {
                withCredentials([
                    usernamePassword(
                        credentialsId: 'github-all-repo-pat',
                        usernameVariable: 'REGISTRY_USERNAME',
                        passwordVariable: 'REGISTRY_PASSWORD'
                    )
                ]) {
                    sh '''
                        set +x
                        printf '%s' "$REGISTRY_PASSWORD" | docker login "$IMAGE_REGISTRY" \\
                          --username "$REGISTRY_USERNAME" \\
                          --password-stdin
                        set -x

                        docker build \\
                          --platform "$IMAGE_PLATFORM" \\
                          --tag "$IMAGE_NAME:$IMAGE_TAG" \\
                          .
                        docker push "$IMAGE_NAME:$IMAGE_TAG"
                        docker logout "$IMAGE_REGISTRY" || true
                    '''
                }
            }
        }

        stage('Update GitOps Image Tag') {
            steps {
                dir('gitops') {
                    deleteDir()
                    git branch: "${GITOPS_BRANCH}",
                        credentialsId: 'github-all-repo-pat',
                        url: "${GITOPS_REPOSITORY}"

                    withCredentials([
                        gitUsernamePassword(
                            credentialsId: 'github-all-repo-pat',
                            gitToolName: 'Default'
                        )
                    ]) {
                        sh '''
                            docker run --rm \\
                              --user "$(id -u):$(id -g)" \\
                              --volumes-from "${JENKINS_CONTAINER_ID:-$HOSTNAME}" \\
                              --workdir "$PWD" \\
                              --env IMAGE_NAME \\
                              --env IMAGE_TAG \\
                              "$YQ_IMAGE" \\
                              -i \\
                              '(.images[] | select(.name == strenv(IMAGE_NAME))).newTag = strenv(IMAGE_TAG) | (.images[] | select(.name == strenv(IMAGE_NAME)) | .newTag) style="double"' \\
                              "$GITOPS_MANIFEST"

                            git diff --check
                            git config user.name 'Jenkins'
                            git config user.email 'jenkins@narrativ.ci'
                            git add "$GITOPS_MANIFEST"

                            if git diff --cached --quiet; then
                                echo "GitOps already points to $IMAGE_TAG; nothing to commit."
                                exit 0
                            fi

                            git commit -m "deploy(marpokat-web-dev): $IMAGE_TAG"
                            git push origin "HEAD:$GITOPS_BRANCH"
                        '''
                    }
                }
            }
        }
    }

    post {
        always {
            // Keep only this build's image on the agent (its layers are the cache of the next build); the test image goes.
            sh '''
                docker image rm "marpokat-web-test:${IMAGE_TAG:-none}" > /dev/null 2>&1 || true
                if docker image inspect "$IMAGE_NAME:${IMAGE_TAG:-none}" > /dev/null 2>&1; then
                    docker images "$IMAGE_NAME" --format '{{.Tag}}' \\
                      | grep -vx "$IMAGE_TAG" \\
                      | xargs -r -I{} docker image rm "$IMAGE_NAME:{}" || true
                fi
                docker builder prune --force --filter until=72h || true
            '''
        }
    }
}
