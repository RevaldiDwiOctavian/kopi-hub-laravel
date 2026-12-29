# Requires -Version 7.4
[CmdletBinding(DefaultParameterSetName = 'Backup')]
param(
    [Parameter(Mandatory, ParameterSetName = 'Backup')]
    [ValidatePattern('^[a-fA-F0-9]{40}$')]
    [string] $Recipient,

    [Parameter(Mandatory, ParameterSetName = 'Restore')]
    [switch] $Restore,

    [Parameter(Mandatory, ParameterSetName = 'Restore')]
    [string] $ExpectedClusterName,

    [Parameter(Mandatory)]
    [string] $ArchivePath,

    [Parameter(Mandatory)]
    [string] $WorkDirectory,

    [string] $PostgresBin,
    [string] $Gpg = 'gpg'
)

$ErrorActionPreference = 'Stop'
$PSNativeCommandUseErrorActionPreference = $true

foreach ($name in 'PGHOST', 'PGPORT', 'PGUSER', 'PGDATABASE') {
    if (-not [Environment]::GetEnvironmentVariable($name)) {
        throw "Set $name explicitly before running backup or restore."
    }
}

if ($env:PGDATABASE -notmatch '^[a-zA-Z0-9_]+$') {
    throw 'Use a plain database name for PGDATABASE.'
}

$archive = $ExecutionContext.SessionState.Path.GetUnresolvedProviderPathFromPSPath($ArchivePath)
$work = (Resolve-Path -LiteralPath $WorkDirectory).ProviderPath
$dump = Join-Path $work "kopihub-$([guid]::NewGuid().ToString('N')).dump"
$partial = "$archive.$([guid]::NewGuid().ToString('N')).partial"

$pgDump = 'pg_dump'
$pgRestore = 'pg_restore'
$psql = 'psql'
if ($PostgresBin) {
    $pgDump = Join-Path $PostgresBin 'pg_dump'
    $pgRestore = Join-Path $PostgresBin 'pg_restore'
    $psql = Join-Path $PostgresBin 'psql'
}

try {
    if ($Restore) {
        if ($env:PGDATABASE -notmatch '_staging$' -or $ExpectedClusterName -notmatch '_staging$') {
            throw 'Restore requires a dedicated staging cluster and database with names ending in _staging.'
        }

        $identity = & $psql -X --no-password -At -F '|' -v ON_ERROR_STOP=1 -c @'
SELECT current_database(), current_setting('cluster_name'), pg_is_in_recovery(),
    EXISTS (SELECT FROM pg_namespace WHERE nspname NOT IN ('public', 'information_schema')
        AND nspname !~ '^pg_')
    OR EXISTS (SELECT FROM pg_depend AS dependency
        JOIN pg_namespace AS namespace ON dependency.refobjid = namespace.oid
        WHERE dependency.refclassid = 'pg_namespace'::regclass AND namespace.nspname = 'public');
'@
        if ($identity -cne "$env:PGDATABASE|$ExpectedClusterName|f|f") {
            throw 'Staging identity did not match or the target is not empty and writable.'
        }

        & $Gpg --batch --no-tty --output $dump --decrypt -- $archive
        & $pgRestore --list -- $dump | Out-Null
        & $pgRestore --no-password --dbname $env:PGDATABASE --no-owner --no-acl --single-transaction --exit-on-error -- $dump
        Write-Output 'Restore committed. Reconcile staging before accepting recovery.'
    } else {
        if (Test-Path -LiteralPath $archive) {
            throw 'Choose a new archive path. Existing backups are never overwritten.'
        }

        & $pgDump --no-password --format=custom --compress=6 --file $dump
        & $pgRestore --list -- $dump | Out-Null
        & $Gpg --batch --no-tty --trust-model always --recipient $Recipient --output $partial --encrypt -- $dump
        [IO.File]::Move($partial, $archive)
        Get-FileHash -Algorithm SHA256 -LiteralPath $archive
    }
} finally {
    foreach ($path in $dump, $partial) {
        if (Test-Path -LiteralPath $path) {
            Remove-Item -LiteralPath $path
        }
    }
}
