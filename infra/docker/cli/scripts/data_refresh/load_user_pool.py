#!/opt/venv/bin/python

import argparse
import csv
import random
import string

from email.errors import HeaderParseError
from email.headerregistry import Address

import boto3


def is_valid_email(email):
    if not email or len(email) > 254:
        return False

    try:
        address = Address(addr_spec=email)
    except (TypeError, ValueError, HeaderParseError):
        return False

    if not address.username or not address.domain or '.' not in address.domain:
        return False

    labels = address.domain.split('.')
    if not all(label and len(label) <= 63 for label in labels):
        return False

    return all(not label.startswith('-') and not label.endswith('-') for label in labels)


def get_user_pool_users(client, user_pool_id):
    users = []
    pagination_token = None

    while True:
        kwargs = {'UserPoolId': user_pool_id}
        if pagination_token:
            kwargs['PaginationToken'] = pagination_token

        response = client.list_users(**kwargs)
        users.extend(response.get('Users', []))
        pagination_token = response.get('PaginationToken')
        if not pagination_token:
            break

    return {user['Username'].lower() for user in users}


def get_database_users(csv_file):
    users = {}
    with open(csv_file, 'r', encoding='utf-8') as handle:
        for row in csv.reader(handle, delimiter='|'):
            if not row:
                continue

            username = row[0].strip().lower()
            if not username:
                continue

            email = row[1].strip() if len(row) > 1 else ''
            users[username] = email

    return users


def get_random_password():
    lower = ''.join(random.choice(string.ascii_lowercase) for _ in range(5))
    upper = ''.join(random.choice(string.ascii_uppercase) for _ in range(5))
    numbers = ''.join(random.choice(string.digits) for _ in range(10))
    characters = lower + upper + numbers
    return ''.join(random.sample(characters, len(characters)))


def main():
    parser = argparse.ArgumentParser(description='Create database users missing from a Cognito user pool')
    parser.add_argument('user_pool_id')
    parser.add_argument('region')
    parser.add_argument('environment')
    parser.add_argument('known_password_id')
    parser.add_argument('default_email')
    parser.add_argument('csv_file')
    parser.add_argument('--dry-run', action='store_true')
    args = parser.parse_args()

    client = boto3.client('cognito-idp', region_name=args.region)
    database_users = get_database_users(args.csv_file)
    cognito_users = get_user_pool_users(client, args.user_pool_id)
    missing_users = sorted(set(database_users) - cognito_users)

    print(f'Database users: {len(database_users)}')
    print(f'Cognito users: {len(cognito_users)}')
    print(f'Missing users: {len(missing_users)}')

    if args.dry_run:
        for username in missing_users:
            print(f'CREATE {username}')
        print('Dry run: no users created')
        return

    for username in missing_users:
        email = database_users[username]
        if not is_valid_email(email):
            print(f'{username}: invalid or missing email; using {args.default_email}')
            email = args.default_email

        print(f'Creating user {username}')
        client.admin_create_user(
            UserPoolId=args.user_pool_id,
            Username=username,
            UserAttributes=[
                {'Name': 'email', 'Value': email},
                {'Name': 'email_verified', 'Value': 'true'}
            ],
            TemporaryPassword=get_random_password(),
            MessageAction='SUPPRESS'
        )

    print(f'Created {len(missing_users)} users')


if __name__ == '__main__':
    main()
