# ============================================================
# Monitoring — triggered vs skipped documents
#
# GuardDuty delivery is at-least-once, so counts are approximate.
# ============================================================

locals {
  document_triggers_metric_namespace = local.name_prefix
}

# EventBridge log targets must be named /aws/events/*.
#checkov:skip=CKV_AWS_158: This EventBridge log group intentionally uses the default AWS-managed log encryption, in line with the other IDP log groups.
#checkov:skip=CKV_AWS_338: This application log group intentionally retains logs for 30 days to limit operational log storage.
resource "aws_cloudwatch_log_group" "document_triggers" {
  name              = "/aws/events/${local.name_prefix}-document-triggers"
  retention_in_days = 30
}

# EventBridge writes to CloudWatch Logs via a resource policy, not a role.
data "aws_iam_policy_document" "document_triggers_log_delivery" {
  statement {
    sid = "EventBridgeWriteDocumentTriggerLogs"
    actions = [
      "logs:CreateLogStream",
      "logs:PutLogEvents",
    ]
    resources = ["${aws_cloudwatch_log_group.document_triggers.arn}:*"]

    principals {
      type = "Service"
      identifiers = [
        "events.amazonaws.com",
        "delivery.logs.amazonaws.com",
      ]
    }
  }
}

resource "aws_cloudwatch_log_resource_policy" "document_triggers" {
  policy_name     = "${local.name_prefix}-document-triggers"
  policy_document = data.aws_iam_policy_document.document_triggers_log_delivery.json
}

# All verdicts: failed scans never reach the trigger rule.
resource "aws_cloudwatch_event_rule" "document_scan_result" {
  name        = "${local.name_prefix}-document-scan-result"
  description = "Log every GuardDuty scan result for Financial Evidence Digital uploads so triggered and skipped documents can be tracked"

  event_pattern = jsonencode({
    source      = ["aws.guardduty"]
    detail-type = ["GuardDuty Malware Protection Object Scan Result"]
    detail = {
      s3ObjectDetails = {
        bucketName = [var.documents_bucket_name]
        objectKey  = [{ prefix = var.documents_key_prefix }]
      }
    }
  })
}

resource "aws_cloudwatch_event_target" "document_scan_result_log" {
  rule = aws_cloudwatch_event_rule.document_scan_result.name
  arn  = aws_cloudwatch_log_group.document_triggers.arn

  depends_on = [aws_cloudwatch_log_resource_policy.document_triggers]
}

# Bucket is the only environment marker on these events.
resource "aws_cloudwatch_event_rule" "classification_outcome" {
  name        = "${local.name_prefix}-classification-outcome"
  description = "Log Classification SM outcomes (classified, failed, skipped) for this environment's documents"

  event_pattern = jsonencode({
    source = ["custom.documentProcessing"]
    detail-type = [
      "DocumentProcessing-Classified",
      "DocumentProcessing-ClassificationFailed",
      "DocumentProcessing-ClassificationSkipped",
    ]
    detail = {
      bucket = [var.documents_bucket_name]
    }
  })
}

resource "aws_cloudwatch_event_target" "classification_outcome_log" {
  rule = aws_cloudwatch_event_rule.classification_outcome.name
  arn  = aws_cloudwatch_log_group.document_triggers.arn

  depends_on = [aws_cloudwatch_log_resource_policy.document_triggers]
}

resource "aws_cloudwatch_log_metric_filter" "documents_triggered" {
  name           = "${local.name_prefix}-documents-triggered"
  log_group_name = aws_cloudwatch_log_group.document_triggers.name
  pattern        = "{ $.source = \"aws.guardduty\" && $.detail.scanResultDetails.scanResultStatus = \"NO_THREATS_FOUND\" }"

  metric_transformation {
    name      = "DocumentsTriggered"
    namespace = local.document_triggers_metric_namespace
    value     = "1"
    unit      = "Count"
  }
}

resource "aws_cloudwatch_log_metric_filter" "documents_skipped" {
  name           = "${local.name_prefix}-documents-skipped"
  log_group_name = aws_cloudwatch_log_group.document_triggers.name
  pattern        = "{ ($.source = \"aws.guardduty\" && $.detail.scanResultDetails.scanResultStatus != \"NO_THREATS_FOUND\") || ($.source = \"custom.documentProcessing\" && $.detail.status = \"SKIPPED\") }"

  metric_transformation {
    name      = "DocumentsSkipped"
    namespace = local.document_triggers_metric_namespace
    value     = "1"
    unit      = "Count"
  }
}
