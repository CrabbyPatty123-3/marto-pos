<?php
declare(strict_types=1);
// Shared MySQL session storage for replaceable hosting instances. Advisory locks
// serialize requests with the same cookie without holding a sale transaction open.
final class DatabaseSessions implements SessionHandlerInterface, SessionUpdateTimestampHandlerInterface {
    private ?string $lock=null;
    public function open(string $path,string $name): bool { return true; }
    private function key(string $id): string { return hash('sha256',$id); }
    public function close(): bool {
        if($this->lock!==null){query('SELECT RELEASE_LOCK(?)',[$this->lock]);$this->lock=null;}
        return true;
    }
    public function validateId(string $id): bool {
        return one('SELECT id_hash FROM web_sessions WHERE id_hash=? AND expires_at>?',[$this->key($id),time()])!==null;
    }
    public function read(string $id): string|false {
        $this->close();$key=$this->key($id);
        if((int)query('SELECT GET_LOCK(?,5)',[$key])->fetchColumn()!==1)throw new RuntimeException('Session is busy.');
        $this->lock=$key;
        return one('SELECT payload FROM web_sessions WHERE id_hash=? AND expires_at>?',[$key,time()])['payload']??'';
    }
    public function write(string $id,string $data): bool {
        query('INSERT INTO web_sessions(id_hash,payload,expires_at) VALUES(?,?,?) ON DUPLICATE KEY UPDATE payload=?,expires_at=?',[$this->key($id),$data,time()+1800,$data,time()+1800]);return true;
    }
    public function updateTimestamp(string $id,string $data): bool { return $this->write($id,$data); }
    public function destroy(string $id): bool {query('DELETE FROM web_sessions WHERE id_hash=?',[$this->key($id)]);return true;}
    public function gc(int $max_lifetime): int|false {return query('DELETE FROM web_sessions WHERE expires_at<? LIMIT 1000',[time()])->rowCount();}
}
