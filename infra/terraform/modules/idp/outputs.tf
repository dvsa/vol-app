output "classify_document_lambda_arn" {
  description = "ARN of the classify-document Lambda"
  value       = aws_lambda_function.classify_document.arn
}

output "classification_sm_arn" {
  description = "ARN of the Classification Step Functions state machine"
  value       = aws_sfn_state_machine.classification.arn
}

output "classification_sm_name" {
  description = "Name of the Classification Step Functions state machine"
  value       = aws_sfn_state_machine.classification.name
}

output "documents_key_prefix" {
  description = "The S3 key prefix the GuardDuty scan result EventBridge rules watch. Needed as the S3 bucket contains many different directories which are redundant to IDP. Useful for confirming the active filter without reading Terraform state."
  value       = var.documents_key_prefix
}

output "extraction_sm_arn" {
  description = "ARN of the Extraction Step Functions state machine"
  value       = aws_sfn_state_machine.extraction.arn
}

output "extraction_sm_name" {
  description = "Name of the Extraction Step Functions state machine"
  value       = aws_sfn_state_machine.extraction.name
}

output "idp_output_bucket_name" {
  description = "Name of the S3 bucket used by BDA to write extraction results"
  value       = aws_s3_bucket.idp_output.bucket
}

output "bda_project_arn" {
  description = "ARN of the Bedrock Data Automation project"
  value       = awscc_bedrock_data_automation_project.idp.project_arn
}

output "bda_blueprint_arn" {
  description = "ARN of the bank statement BDA blueprint"
  value       = awscc_bedrock_blueprint.bank_statement.blueprint_arn
}

output "idp_output_bucket_arn" {
  description = "ARN of the BDA output S3 bucket"
  value       = aws_s3_bucket.idp_output.arn
}

output "ai_analysis_sm_arn" {
  description = "ARN of the AI Analysis Step Functions state machine"
  value       = aws_sfn_state_machine.ai_analysis.arn
}

output "ai_analysis_sm_name" {
  description = "Name of the AI Analysis Step Functions state machine"
  value       = aws_sfn_state_machine.ai_analysis.name
}

output "extract_s3_json_field_lambda_arn" {
  description = "ARN of the extract-s3-json-field Lambda"
  value       = aws_lambda_function.extract_s3_json_field.arn
}

output "analyse_financial_document_sm_arn" {
  description = "ARN of the AnalyseFinancialDocument orchestrator Step Functions state machine"
  value       = aws_sfn_state_machine.analyse_financial_document.arn
}

output "analyse_financial_document_sm_name" {
  description = "Name of the AnalyseFinancialDocument orchestrator Step Functions state machine"
  value       = aws_sfn_state_machine.analyse_financial_document.name
}

output "bank_statement_check_prompt_arn" {
  description = "ARN of the Bedrock managed prompt for bank statement quality checks"
  value       = awscc_bedrock_prompt.bank_statement_check.arn
}

output "bank_statement_check_prompt_version_arn" {
  description = "ARN of the currently active immutable Bedrock prompt version used by the AI Analysis SM"
  value       = awscc_bedrock_prompt_version.bank_statement_check.arn
}

output "document_triggers_log_group_name" {
  description = "Name of the CloudWatch log group recording GuardDuty scan results and Classification SM outcomes for IDP documents. The DocumentsTriggered and DocumentsSkipped metrics are derived from it."
  value       = aws_cloudwatch_log_group.document_triggers.name
}

output "document_triggers_metric_namespace" {
  description = "CloudWatch metric namespace holding the DocumentsTriggered and DocumentsSkipped metrics."
  value       = local.document_triggers_metric_namespace
}
