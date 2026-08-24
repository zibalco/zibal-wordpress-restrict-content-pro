<?php
/**
 * PHP 5.6-7.x interface signatures for the Zibal session classes.
 */

trait ZIBAL_ArrayAccess_Compatibility {
    public function offsetExists( $offset ) {
        return isset( $this->container[ $offset ] );
    }

    public function offsetGet( $offset ) {
        return isset( $this->container[ $offset ] ) ? $this->container[ $offset ] : null;
    }

    public function offsetSet( $offset, $data ) {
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

    public function offsetUnset( $offset ) {
        unset( $this->container[ $offset ] );
        $this->dirty = true;
    }
}

trait ZIBAL_Iterator_Compatibility {
    public function current() {
        return current( $this->container );
    }

    public function key() {
        return key( $this->container );
    }

    public function next() {
        next( $this->container );
    }

    public function rewind() {
        reset( $this->container );
    }

    public function valid() {
        return $this->offsetExists( $this->key() );
    }

    public function count() {
        return count( $this->container );
    }
}
