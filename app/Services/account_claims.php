<?php
// Returning customers who want an online account for their existing record.
// Phone + last 4 of the IC is not enough to prove who someone is, so nothing is opened or changed online:
// staff approve the request, and a one-time link goes to the WhatsApp number already on file.

/** Ask for an account. Returns false when a request is already waiting. */
function claim_request(int $customerId, string $ip): bool
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        q('SELECT id FROM customers WHERE id = ? FOR UPDATE', [$customerId]);
        $waiting = q("SELECT 1 FROM account_claims WHERE customer_id = ? AND status = 'pending' FOR UPDATE", [$customerId])->fetchColumn();
        if (!$waiting) {
            q("INSERT INTO account_claims (customer_id, status, ip, created_at) VALUES (?, 'pending', ?, ?)", [$customerId, $ip, now()]);
        }
        $pdo->commit();
        return !$waiting;
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }
}

/** Requests waiting for staff, oldest first. */
function claims_pending(): array
{
    return q("SELECT cl.*, c.full_name, c.phone FROM account_claims cl JOIN customers c ON c.id = cl.customer_id
               WHERE cl.status = 'pending' ORDER BY cl.created_at")->fetchAll();
}

function claim_pending_for(int $customerId): ?array
{
    return q("SELECT * FROM account_claims WHERE customer_id = ? AND status = 'pending' LIMIT 1", [$customerId])->fetch() ?: null;
}

/** Answer a customer's waiting request: 'approved' or 'declined'. Returns true when there was one. */
function claim_close(int $customerId, string $status, int $userId): bool
{
    return q("UPDATE account_claims SET status = ?, handled_by = ?, handled_at = ? WHERE customer_id = ? AND status = 'pending'",
        [$status, $userId, now(), $customerId])->rowCount() > 0;
}
