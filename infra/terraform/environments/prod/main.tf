data "aws_sns_topic" "cloudwatch_alerts" {
  name = "cloudwatch-alerts"
}

locals {
  #testing tf plan
  service_names = ["api", "selfserve", "internal", "cli"]

  legacy_service_names = ["API", "IUWEB", "SSWEB", "RENDERER"]

  supporting_service_names = ["liquibase"]

  application_parameters_arn = "arn:aws:ssm:eu-west-1:146997448015:parameter/applicationparams/app/*"

  task_exec_iam_role_statements = [
    {
      effect = "Allow"
      actions = [
        "secretsmanager:GetSecretValue"
      ]
      resources = [
        data.aws_secretsmanager_secret.this["api"].arn,
        data.aws_secretsmanager_secret.infra.arn
      ]
    },
  ]

  task_iam_role_statements = [
    {
      effect = "Allow"
      actions = [
        "secretsmanager:GetSecretValue"
      ]
      resources = [
        data.aws_secretsmanager_secret.this["api"].arn
      ]
    },
    {
      effect = "Allow"
      actions = [
        "ssm:GetParametersByPath"
      ]
      resources = [
        local.application_parameters_arn
      ]
    },
    {
      effect = "Allow"
      actions = [
        "kms:Decrypt"
      ]
      resources = [
        data.aws_kms_alias.ssm.target_key_arn
      ]
    },
    {
      effect = "Allow"
      actions = [
        "events:PutEvents"
      ]
      resources = [
        "arn:aws:events:eu-west-1:146997448015:event-bus/default"
      ]
      conditions = [
        {
          test     = "StringEquals"
          variable = "events:source"
          values   = ["vol.api"]
        }
      ]
    },
    {
      effect = "Allow"
      actions = [
        "sts:AssumeRole"
      ]
      resources = [
        "arn:aws:iam::259405524870:role/txc-prod-consumer-role",
        "arn:aws:iam::054614622558:role/DBAM-ProdToDev-AssumeRole"
      ]
    },
    {
      effect = "Allow"
      actions = [
        "cognito-idp:AdminUpdateUserAttributes",
        "cognito-idp:AdminSetUserPassword",
        "cognito-idp:AdminRespondToAuthChallenge",
        "cognito-idp:AdminResetUserPassword",
        "cognito-idp:AdminInitiateAuth",
        "cognito-idp:AdminGetUser",
        "cognito-idp:AdminEnableUser",
        "cognito-idp:AdminDisableUser",
        "cognito-idp:AdminDeleteUser",
        "cognito-idp:AdminCreateUser",
      ]
      resources = data.aws_cognito_user_pools.this.arns
    },
    {
      effect = "Allow"
      actions = [
        "sqs:SendMessageBatch",
        "sqs:SendMessage",
        "sqs:ReceiveMessage",
        "sqs:PurgeQueue",
        "sqs:ListDeadLetterSourceQueues",
        "sqs:GetQueueAttributes",
        "sqs:DeleteMessageBatch",
        "sqs:DeleteMessage"
      ]
      resources = [
        "arn:aws:sqs:eu-west-1:146997448015:APP-OLCS-PRI-CHGET-INSOLVENCY-DLQ",
        "arn:aws:sqs:eu-west-1:146997448015:APP-OLCS-PRI-CHGET-INSOLVENCY",
        "arn:aws:sqs:eu-west-1:146997448015:APP-OLCS-PRI-CHGET-DLQ",
        "arn:aws:sqs:eu-west-1:146997448015:APP-OLCS-PRI-CHGET"
      ]
    },
    {
      effect = "Allow"
      actions = [
        "s3:PutObject",
      ]
      resources = [
        "arn:aws:s3:::app-olcs-pri-olcs-autotest-s3/*",
        "arn:aws:s3:::app-vol-content/*"
      ]
    },
    {
      effect = "Allow"
      actions = [
        "s3:GetObject",
        "s3:PutObject",
        "s3:ListBucket",
        "s3:DeleteObject"
      ]
      resources = [
        "arn:aws:s3:::app-shd-pri-olcsci-build-s3",
        "arn:aws:s3:::app-shd-pri-olcsci-build-s3/*"
      ]
    },
    {
      effect = "Allow"
      actions = [
        "rds:CreateDBClusterSnapshot",
        "rds:DescribeDBClusterSnapshots",
        "rds:DeleteDBClusterSnapshot",
        "rds:ModifyDBClusterSnapshotAttribute"
      ]
      resources = [
        "arn:aws:rds:eu-west-1:146997448015:cluster:prod-aurora-olcsdb-cluster",
        "arn:aws:rds:eu-west-1:146997448015:cluster:olcs-anon-*",
        "arn:aws:rds:eu-west-1:146997448015:cluster:ni-extract-*",
        "arn:aws:rds:eu-west-1:146997448015:cluster-snapshot:olcs-anon-*",
        "arn:aws:rds:eu-west-1:146997448015:cluster-snapshot:olcs-db-anon-*",
        "arn:aws:rds:eu-west-1:146997448015:cluster-snapshot:ni-extract-*"
      ]
    },
    {
      effect = "Allow"
      actions = [
        "rds:DescribeDBClusters"
      ]
      resources = [
        "arn:aws:rds:eu-west-1:146997448015:cluster:prod-aurora-olcsdb-cluster",
        "arn:aws:rds:eu-west-1:146997448015:cluster:olcs-*",
        "arn:aws:rds:eu-west-1:146997448015:cluster:ni-extract-*"
      ]
    },
    {
      effect = "Allow"
      actions = [
        "rds:RestoreDBClusterFromSnapshot",
        "rds:AddTagsToResource"
      ]
      resources = [
        "arn:aws:rds:eu-west-1:146997448015:cluster-snapshot:olcs-anon-*",
        "arn:aws:rds:eu-west-1:146997448015:cluster-snapshot:ni-extract-*",
        "arn:aws:rds:eu-west-1:146997448015:cluster:olcs-anon-*",
        "arn:aws:rds:eu-west-1:146997448015:cluster:ni-extract-*",
        "arn:aws:rds:eu-west-1:146997448015:subgrp:app-olcs-rds-*"
      ]
    },
    {
      effect = "Allow"
      actions = [
        "rds:CreateDBInstance"
      ]
      resources = [
        "arn:aws:rds:eu-west-1:146997448015:cluster:olcs-anon-*",
        "arn:aws:rds:eu-west-1:146997448015:cluster:ni-extract-*",
        "arn:aws:rds:eu-west-1:146997448015:db:olcs-anon-*",
        "arn:aws:rds:eu-west-1:146997448015:db:ni-extract-*"

      ]
    },
    {
      effect = "Allow"
      actions = [
        "rds:DescribeDBInstances"
      ]
      resources = [
        "arn:aws:rds:eu-west-1:146997448015:db:*",
      ]
    },
    {
      effect = "Allow"
      actions = [
        "rds:DeleteDBInstance",
        "rds:DeleteDBCluster"
      ]
      resources = [
        "arn:aws:rds:eu-west-1:146997448015:cluster:olcs-anon-*",
        "arn:aws:rds:eu-west-1:146997448015:cluster:ni-extract-*",
        "arn:aws:rds:eu-west-1:146997448015:db:olcs-anon-*",
        "arn:aws:rds:eu-west-1:146997448015:db:ni-extract-*"
      ]
    },
    {
      effect = "Allow"
      actions = [
        "s3:GetObject",
        "s3:PutObject",
        "s3:ListBucket"
      ]
      resources = [
        "arn:aws:s3:::app-olcs-pri-integration-dva-s3",
        "arn:aws:s3:::app-olcs-pri-integration-dva-s3/*",
        "arn:aws:s3:::app-olcs-pri-integration-reporting-s3",
        "arn:aws:s3:::app-olcs-pri-integration-reporting-s3/*",
        "arn:aws:s3:::app-mc-pri-integration-data-s3",
        "arn:aws:s3:::app-mc-pri-integration-data-s3/*",
        "arn:aws:s3:::devapp-shd-pri-olcsci-build-s3",
        "arn:aws:s3:::devapp-shd-pri-olcsci-build-s3/*"
      ]
    }
  ]
}

data "aws_ecr_repository" "this" {
  for_each = toset(local.service_names)

  name = "vol-app/${each.key}"
}

data "aws_ecr_repository" "sservice" {
  for_each = toset(local.supporting_service_names)

  name = "vol-app/${each.key}"
}

data "aws_ecr_repository" "gotenberg" {
  name = "vol-app/gotenberg"
}

data "aws_security_group" "this" {
  for_each = toset(local.legacy_service_names)

  name = "APP-OLCS-PRI-${each.key}-SG"
}

data "aws_subnets" "this" {
  for_each = toset(setunion(local.legacy_service_names, ["BATCH"]))

  filter {
    name = "tag:Name"
    values = [
      "APP-OLCS-PRI-${each.key}-1A",
      "APP-OLCS-PRI-${each.key}-1B",
      "APP-OLCS-PRI-${each.key}-1C"
    ]
  }
}

data "aws_secretsmanager_secret" "this" {
  for_each = toset(setsubtract(local.service_names, ["cli"]))

  name = "APP-BASE-SM-APPLICATION-${upper(each.key)}"
}

data "aws_secretsmanager_secret" "infra" {
  name = "APP-BASE-SM-INFRA"
}

data "aws_kms_alias" "ssm" {
  name = "alias/aws/ssm"
}

data "aws_cognito_user_pools" "this" {
  name = "DVSA-APP-COGNITO-USERS"
}

data "aws_lb" "this" {
  for_each = setsubtract(local.legacy_service_names, ["RENDERER"])

  name = "APP-OLCS-${each.key == "SSWEB" ? "PUB" : "PRI"}-${(each.key == "API" ? "SVCS" : each.key)}-ALB"
}

data "aws_lb_listener" "this" {
  for_each = setsubtract(local.legacy_service_names, ["RENDERER"])

  load_balancer_arn = data.aws_lb.this[each.key].arn
  port              = each.key == "API" ? 80 : 443
}
data "aws_lb_listener" "renderer" {

  load_balancer_arn = data.aws_lb.this["API"].arn
  port              = 443
}
data "aws_lb" "iuweb-pub" {
  name = "APP-OLCS-PUB-IUWEB-ALB"
}

data "aws_lb_listener" "iuweb-pub" {
  load_balancer_arn = data.aws_lb.iuweb-pub.arn
  port              = 443
}


data "aws_vpc" "this" {
  filter {
    name = "tag:Name"
    values = [
      "APP-VPC"
    ]
  }
}

module "service" {
  source = "../../modules/service"

  environment = "prod"

  legacy_environment = "APP"

  dva_ni_export_s3uri        = module.parameters.dva_ni_export_s3uri
  slack_alerts_sns_topic_arn = data.aws_sns_topic.cloudwatch_alerts.arn

  domain_env = "app"

  domain_name    = "dvsacloud.uk"
  assets_version = var.assets_version

  vpc_id = data.aws_vpc.this.id

  elasticache_url = "tcp://cache.app.olcs.dvsacloud.uk:6379"

  services = {
    "api" = {
      cpu             = 2048
      memory          = 4096
      autoscaling_min = 3

      listener_rule_enable = true

      version    = var.api_image_tag
      repository = data.aws_ecr_repository.this["api"].repository_url

      task_iam_role_statements = local.task_iam_role_statements

      task_exec_iam_role_statements = local.task_exec_iam_role_statements

      subnet_ids = data.aws_subnets.this["API"].ids

      security_group_ids = [
        data.aws_security_group.this["API"].id
      ]

      lb_listener_arn                   = data.aws_lb_listener.this["API"].arn
      lb_arn                            = data.aws_lb.this["API"].arn
      listener_rule_host_header         = ["api.*"]
      listener_rule_host_header_proving = ["proving-api.*"]
    }

    "internal" = {
      cpu             = 2048
      memory          = 4096
      autoscaling_min = 1

      listener_rule_enable = true

      version    = var.internal_image_tag
      repository = data.aws_ecr_repository.this["internal"].repository_url

      add_cdn_url_to_env = true

      task_iam_role_statements = [
        {
          effect = "Allow"
          actions = [
            "secretsmanager:GetSecretValue"
          ]
          resources = [
            data.aws_secretsmanager_secret.this["internal"].arn
          ]
        },
        {
          effect = "Allow"
          actions = [
            "ssm:GetParametersByPath"
          ]
          resources = [
            local.application_parameters_arn
          ]
        },
        {
          effect = "Allow"
          actions = [
            "kms:Decrypt"
          ]
          resources = [
            data.aws_kms_alias.ssm.target_key_arn
          ]
        },
      ]

      subnet_ids = data.aws_subnets.this["IUWEB"].ids

      security_group_ids = [
        data.aws_security_group.this["IUWEB"].id
      ]

      lb_listener_arn                   = data.aws_lb_listener.this["IUWEB"].arn
      iuweb_pub_listener_arn            = data.aws_lb_listener.iuweb-pub.arn
      lb_arn                            = data.aws_lb.this["IUWEB"].arn
      listener_rule_host_header         = ["iuweb.*"]
      listener_rule_host_header_proving = ["proving-iuweb.*"]
    }

    "selfserve" = {
      cpu             = 2048
      memory          = 4096
      autoscaling_min = 1

      listener_rule_enable = true

      version    = var.selfserve_image_tag
      repository = data.aws_ecr_repository.this["selfserve"].repository_url

      add_cdn_url_to_env = true

      task_iam_role_statements = [
        {
          effect = "Allow"
          actions = [
            "secretsmanager:GetSecretValue"
          ]
          resources = [
            data.aws_secretsmanager_secret.this["selfserve"].arn
          ]
        },
        {
          effect = "Allow"
          actions = [
            "ssm:GetParametersByPath"
          ]
          resources = [
            local.application_parameters_arn
          ]
        },
        {
          effect = "Allow"
          actions = [
            "kms:Decrypt"
          ]
          resources = [
            data.aws_kms_alias.ssm.target_key_arn
          ]
        },
      ]

      subnet_ids = data.aws_subnets.this["SSWEB"].ids

      security_group_ids = [
        data.aws_security_group.this["SSWEB"].id
      ]

      lb_listener_arn                   = data.aws_lb_listener.this["SSWEB"].arn
      lb_arn                            = data.aws_lb.this["SSWEB"].arn
      listener_rule_host_header         = ["ssweb.*", "www.*"]
      listener_rule_host_header_proving = ["proving-ssweb.*", "www.proving.*"]
    }
    "pdf-converter" = {
      cpu    = 1024
      memory = 2048

      enable_autoscaling_policies = true

      version    = "latest"
      repository = data.aws_ecr_repository.gotenberg.repository_url

      set_custom_port = true

      listener_rule_enable = true

      task_iam_role_statements = []

      subnet_ids = data.aws_subnets.this["RENDERER"].ids

      security_group_ids = [
        data.aws_security_group.this["RENDERER"].id
      ]

      lb_listener_arn           = data.aws_lb_listener.renderer.arn
      lb_arn                    = data.aws_lb.this["API"].arn
      listener_rule_host_header = ["renderer.*"]
      listener_rule_priority    = 5
    }
  }
  batch = {
    cli_version = var.cli_image_tag

    liquibase_version = var.liquibase_image_tag

    cli_repository       = data.aws_ecr_repository.this["cli"].repository_url
    liquibase_repository = data.aws_ecr_repository.sservice["liquibase"].repository_url
    api_secret_file      = data.aws_secretsmanager_secret.this["api"].arn

    task_iam_role_statements = local.task_iam_role_statements

    subnet_ids = data.aws_subnets.this["BATCH"].ids

    alert_emails = [
      "dvsa.tss-support+prod_olcs_jobs@bjss.com"
    ]

    jobs = [
      {
        name     = "retrieval-link-purge",
        commands = ["batch:retrieval-link-purge"],
        timeout  = 3600,
        schedule = ["cron(30 03 * * ? *)"],
      },
      {
        name     = "cache-clear",
        commands = ["batch:cache-clear", "--flush-all", "--force"],
        timeout  = 300,
      },
      {
        name     = "ch-vs-olcs-diffs",
        commands = ["batch:ch-vs-olcs-diffs"],
      },
      {
        name     = "clean-up-variations",
        commands = ["batch:clean-up-variations"],
        timeout  = 43200,
        schedule = ["cron(00 02 * * ? *)"],
      },
      {
        name     = "cns",
        commands = ["batch:cns"],
        timeout  = 43200,
        schedule = ["cron(30 18 7 * ? *)"],
      },
      {
        name     = "create-psv-licence-surrender-task",
        commands = ["batch:create-psv-licence-surrender-tasks"],
        timeout  = 43200,
        schedule = ["cron(30 18 7 * ? *)"],
      },
      {
        name     = "psv-operator-list-export",
        commands = ["batch:data-gov-uk-export", "--report-name", "psv-operator-list"],
        timeout  = 43200,
        schedule = ["cron(0 23 ? * 2 *)"],
      },
      {
        name     = "international-goods-export",
        commands = ["batch:data-gov-uk-export", "--report-name", "international-goods"],
        timeout  = 43200,
        schedule = ["cron(0 23 ? * 2 *)"],
      },
      {
        name     = "tc-bus-variation",
        commands = ["batch:data-gov-uk-export", "--report-name", "bus-variation", "-v"],
        timeout  = 43200,
        schedule = ["cron(0 23 ? * 2 *)"],
      },
      {
        name     = "tc-bus-registered",
        commands = ["batch:data-gov-uk-export", "--report-name", "bus-registered-only", "-v"],
        timeout  = 43200,
        schedule = ["cron(0 23 ? * 2 *)"],
      },
      {
        name     = "tc-operator-licence",
        commands = ["batch:data-gov-uk-export", "--report-name", "operator-licence", "-v"],
        timeout  = 43200,
        schedule = ["cron(0 23 ? * 2 *)"],
      },
      {
        name     = "data-retention-populate",
        commands = ["batch:data-retention", "--populate"],
        timeout  = 7200
      },
      {
        name     = "data-retention-precheck",
        commands = ["batch:data-retention", "--precheck"],
        timeout  = 7200
      },
      {
        name     = "data-retention-delete",
        commands = ["batch:data-retention", "--delete"],
        timeout  = 7200
      },
      {
        name     = "data-retention-postcheck",
        commands = ["batch:data-retention", "--postcheck"],
        timeout  = 7200
      },
      {
        name     = "database-maintenance",
        commands = ["batch:database-maintenance"],
      },
      {
        name     = "digital-continuation-reminders",
        commands = ["batch:digital-continuation-reminders"],
        timeout  = 43200,
        schedule = ["cron(00 02 * * ? *)"],
      },
      {
        name     = "duplicate-vehicle-warning",
        commands = ["batch:duplicate-vehicle-warning"],
        timeout  = 43200,
        schedule = ["cron(15 18 ? * 2-6 *)"],
      },
      {
        name     = "duplicate-vehicle-removal",
        commands = ["batch:duplicate-vehicle-removal"],
        timeout  = 43200,
        schedule = ["cron(30 21 * * ? *)"],
      },
      {
        name     = "enqueue-ch-compare",
        commands = ["batch:enqueue-ch-compare"],
        timeout  = 1800,
        schedule = ["cron(0 21 ? * 3#2 *)",
        "cron(0 21 ? * 3#4 *)"],
      },
      {
        name     = "expire-bus-registration",
        commands = ["batch:expire-bus-registration"],
        timeout  = 43200,
        schedule = ["cron(05 00 * * ? *)"],
      },
      {
        name     = "flag-urgent-tasks",
        commands = ["batch:flag-urgent-tasks"],
        timeout  = 1800,
        schedule = ["cron(0 * * * ? *)"],
      },
      {
        name     = "import-users-from-csv",
        commands = ["batch:import-users-from-csv"],
      },
      {
        name     = "inspection-request-email",
        commands = ["batch:inspection-request-email"],
        timeout  = 1800,
        schedule = ["cron(0 * * * ? *)"],
      },
      {
        name     = "interim-end-date-enforcement",
        commands = ["batch:interim-end-date-enforcement"],
        timeout  = 43200,
        schedule = ["cron(00 02 * * ? *)"],
      },
      {
        name     = "last-tm-letter",
        commands = ["batch:last-tm-letter", "-v"],
        timeout  = 43200,
        schedule = ["cron(30 6 ? * 2-7 *)"],
      },
      {
        name     = "licence-status-rules",
        commands = ["batch:licence-status-rules"],
        timeout  = 1800,
        schedule = ["cron(0 * * * ? *)"],
      },
      {
        name     = "process-cl",
        commands = ["batch:process-cl"],
      },
      {
        name     = "process-inbox",
        commands = ["batch:process-inbox"],
        timeout  = 43200,
        schedule = ["cron(0 07 * * ? *)"],
      },
      {
        name     = "process-ntu",
        commands = ["batch:process-ntu"],
        timeout  = 43200,
        schedule = ["cron(0 18 ? * 2-6 *)"],
      },
      {
        name     = "remove-read-audit",
        commands = ["batch:remove-read-audit"],
        timeout  = 43200,
        schedule = ["cron(0 22 ? * 1 *)"],
      },
      {
        name     = "resolve-payments",
        commands = ["batch:resolve-payments"],
        timeout  = 150,
        schedule = ["cron(0/5 * * * ? *)"],
      },
      {
        name     = "cancel-unsubmitted-bilateral",
        commands = ["permits:cancel-unsubmitted-bilateral"],
      },
      {
        name     = "close-expired-windows",
        commands = ["permits:close-expired-windows", "-v"],
        timeout  = 43200,
        schedule = ["cron(45 00 * * ? *)"],
      },
      {
        name     = "mark-expired-permits",
        commands = ["permits:mark-expired-permits", "-v"],
        timeout  = 43200,
        schedule = ["cron(15 06 * * ? *)"],
      },
      {
        name     = "process-queue-general",
        commands = ["queue:process-queue", "--exclude", "que_typ_ch_compare,que_typ_create_gds_vehicle_list,que_typ_create_psv_vehicle_list,que_typ_disc_printing,que_typ_print,que_typ_disc_printing_print,que_typ_create_com_lic,que_typ_remove_deleted_docs,que_typ_permit_generate,que_typ_permit_print,que_typ_run_ecmt_scoring,que_typ_accept_ecmt_scoring,que_typ_irhp_permits_allocate", "--queue-duration", "110", ],
        timeout  = 120,
        schedule = ["cron(0/2 * * * ? *)"],
      },
      {
        name     = "process-queue-community-licences",
        commands = ["queue:process-queue", "--type", "que_typ_create_com_lic"],
        timeout  = 90,
        schedule = ["cron(0/2 * * * ? *)"],
      },
      {
        name     = "process-queue-disc-generation",
        commands = ["queue:process-queue", "--type", "que_typ_create_gds_vehicle_list,que_typ_create_psv_vehicle_list,que_typ_disc_printing"],
        timeout  = 90,
        schedule = ["cron(0/2 * * * ? *)"],
      },
      {
        name     = "process-queue-disc-print",
        commands = ["queue:process-queue", "--type", "que_typ_disc_printing_print", "--queue-duration", "840"],
        timeout  = 850,
        schedule = ["cron(0/15 * * * ? *)"],
      },
      {
        name     = "process-queue-ecmt-accept",
        commands = ["queue:process-queue", "--type", "que_typ_accept_ecmt_scoring"],
        timeout  = 90,
        schedule = ["cron(0/2 * * * ? *)"],
      },
      {
        name     = "process-queue-irhp-allocate",
        commands = ["queue:process-queue", "--type", "que_typ_irhp_permits_allocate"],
        timeout  = 90,
        schedule = ["cron(0/2 * * * ? *)"],
      },
      {
        name     = "process-queue-permit-generation",
        commands = ["queue:process-queue", "--type", "que_typ_permit_generate"],
        timeout  = 90,
        schedule = ["cron(0/2 * * * ? *)"],
      },
      {
        name     = "process-queue-permit-print",
        commands = ["queue:process-queue", "--type", "que_typ_permit_print", "--queue-duration", "840"],
        timeout  = 850,
        schedule = ["cron(0/15 * * * ? *)"],
      },
      {
        name     = "process-queue-print",
        commands = ["queue:process-queue", "--type", "que_typ_print"],
        timeout  = 90,
        schedule = ["cron(0/2 * * * ? *)"],
      },
      {
        name     = "process-company-profile",
        commands = ["queue:process-company-profile", "-v"],
        timeout  = 150,
        schedule = ["cron(0/5 * * * ? *)"],
      },
      {
        name     = "company-profile-dlq",
        commands = ["queue:company-profile-dlq", "-v"],
        timeout  = 900,
        schedule = ["cron(0/30 * * * ? *)"],
      },
      {
        name     = "process-insolvency",
        commands = ["queue:process-insolvency", "-v"],
        timeout  = 900,
        schedule = ["cron(0/30 * * * ? *)"],
      },
      {
        name     = "process-insolvency-dlq",
        commands = ["queue:process-insolvency-dlq", "-v"],
        timeout  = 900,
        schedule = ["cron(0/30 * * * ? *)"],
      },
      {
        name     = "transxchange-consumer",
        commands = ["queue:transxchange-consumer", "-v"],
        timeout  = 90,
        schedule = ["cron(0/2 * * * ? *)"],
      },
      {
        name    = "liquibase",
        type    = "liquibase",
        queue   = "liquibase",
        timeout = 7200, # 120 minutes: long-running patches
      },
      {
        name              = "sas-mi-extract",
        commands          = ["/mnt/data/scripts/sas_mi_extract.sh"],
        type              = "scripts",
        ephemeral_storage = 50,
        schedule          = ["cron(00 01 * * ? *)"],
      },
      {
        name     = "import-anondb",
        commands = ["/mnt/data/scripts/import_anondb.sh"],
        type     = "scripts"
        cpu      = 2,
        memory   = 8192,
      },
      {
        name     = "populate-anondb",
        commands = ["/mnt/data/scripts/populate_anondb.sh"],
        type     = "scripts"
      },
      {
        name              = "ni-compliance",
        commands          = ["/mnt/data/scripts/niextract/ni_dvacompliance.sh"],
        ephemeral_storage = 50,
        type              = "scripts",
        schedule          = ["cron(00 01 * * ? *)"]
        timeout           = 86400,
      },
      {
        name     = "first-tm-letter",
        commands = ["batch:first-tm-letter", "-v"],
        timeout  = 43200,
        schedule = ["cron(30 6 ? * 2-7 *)"],
      }
    ]
  }
}

resource "null_resource" "deployed_versions" {
  triggers = {
    deployed_api_image_tag       = var.api_image_tag
    deployed_internal_image_tag  = var.internal_image_tag
    deployed_selfserve_image_tag = var.selfserve_image_tag
    deployed_cli_image_tag       = var.cli_image_tag
    deployed_liquibase_image_tag = var.liquibase_image_tag
    deployed_assets_version      = var.assets_version
  }
}
