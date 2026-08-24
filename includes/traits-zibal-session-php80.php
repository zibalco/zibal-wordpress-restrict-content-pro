<?php
/**
 * PHP 8.x interface signatures for the Zibal session classes.
 */

trait ZIBAL_ArrayAccess_Compatibility {
    public function offsetExists( $offset ): bool {
        return isset( $this->container[ $offset ] );
    }

    public function offsetGet( $offset ): mixed {
        return isset( $this->container[ $offset ] ) ? $this->container[ $offset ] : null;
    }

    public function offsetSet( $offset, $data ): void {
        if ( is_array( $data ) ) {
            $data = new self( $data );
        }
        if ( $offset === null ) {
            $this->container[] = $data;
        } else {
            $this->container[ $offset ] = $data;
        }
        $this->dirty = true;
    }

    public function offsetUnset( $offset ): void {
        unset( $this->container[ $offset ] );
        $this->dirty = true;
    }
}

trait ZIBAL_Iterator_Compatibility {
    public function current(): mixed {
        return current( $this->container );
    }

    public function key(): mixed {
        return key( $this->container );
    }

    public function next(): void {
        next( $this->container );
    }

    public function rewind(): void {
        reset( $this->container );
    }

    public function valid(): bool {
        return $this->offsetExists( $this->key() );
    }

    public function count(): int {
        return count( $this->container );
    }
}
