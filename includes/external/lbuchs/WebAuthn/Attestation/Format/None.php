<?php


namespace lbuchs\WebAuthn\Attestation\Format;
use lbuchs\WebAuthn\Attestation\AuthenticatorData;
use lbuchs\WebAuthn\WebAuthnException;

class None extends FormatBase {


    public function __construct($AttestionObject, AuthenticatorData $authenticatorData) {
        // PATCH 4 (customers_auth): attStmt of format none must be empty
        if (!\is_array($AttestionObject) || !isset($AttestionObject['attStmt']) || !\is_array($AttestionObject['attStmt']) || \count($AttestionObject['attStmt']) !== 0) {
            throw new WebAuthnException('invalid attestation statement: attStmt must be empty for format none', WebAuthnException::INVALID_DATA);
        }
        parent::__construct($AttestionObject, $authenticatorData);
    }


    /*
     * returns the key certificate in PEM format
     * @return string
     */
    public function getCertificatePem() {
        return null;
    }

    /**
     * @param string $clientDataHash
     */
    public function validateAttestation($clientDataHash) {
        return true;
    }

    /**
     * validates the certificate against root certificates.
     * Format 'none' does not contain any ca, so always false.
     * @param array $rootCas
     * @return boolean
     * @throws WebAuthnException
     */
    public function validateRootCertificate($rootCas) {
        return false;
    }
}
