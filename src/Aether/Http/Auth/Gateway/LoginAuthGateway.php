<?php

/*
 *
 *      █████╗ ███████╗████████╗██╗  ██╗███████╗██████╗         ██████╗ ██╗  ██╗██████╗
 *     ██╔══██╗██╔════╝╚══██╔══╝██║  ██║██╔════╝██╔══██╗        ██╔══██╗██║  ██║██╔══██╗
 *     ███████║█████╗     ██║   ███████║█████╗  ██████╔╝ █████╗ ██████╔╝███████║██████╔╝
 *     ██╔══██║██╔══╝     ██║   ██╔══██║██╔══╝  ██╔══██╗ ╚════╝ ██╔═══╝ ██╔══██║██╔═══╝
 *     ██║  ██║███████╗   ██║   ██║  ██║███████╗██║  ██║        ██║     ██║  ██║██║
 *     ╚═╝  ╚═╝╚══════╝   ╚═╝   ╚═╝  ╚═╝╚══════╝╚═╝  ╚═╝        ╚═╝     ╚═╝  ╚═╝╚═╝
 *
 *                  The divine secure, lightweight PHP framework
 *                   < 1 Mo • Zero dependencies • Pure PHP 8.3+
 *
 *  Built from scratch. No bloat. OOP Embedded.
 *
 *  @author: dawnl3ss (Alex') ©2026 — All rights reserved
 *  Source available • Commercial license required for redistribution
 *  → https://aetherphp.net
 *  → https://github.com/Aether-PHP/Aether-PHP
 *
*/
declare(strict_types=1);

namespace Aether\Http\Auth\Gateway;

use Aether\Http\Auth\AuthInstance;
use Aether\Http\Auth\User\UserFactory;
use Aether\Http\Auth\User\UserInstance;
use Aether\Security\PasswordHashingTrait;


class LoginAuthGateway extends AuthInstance implements AuthGatewayEventInterface {
    use PasswordHashingTrait;

    public function __construct(string $_email, string $_password){
        parent::__construct($_email, $_password);
    }

    /**
     * Auth job's purpose : check if provided data are corrects
     *
     * @return bool
     */
    public function _tryAuth() : bool {
        if (!$this->_dbconn->_table($_ENV["AUTH_TABLE_GATEWAY"])->_exist()->_where("email", $this->_email)->_send())
            return $this->_setStatus($this->_onFailure(), false);

        $_data = Aether()->_db()->_mysql($_ENV["AUTH_DATABASE_GATEWAY"])
            ->_table($_ENV["AUTH_TABLE_GATEWAY"])
            ->_select('*')
            ->_where("email", $this->_email)
            ->_send()[0];

        if (!$this->_checkPassword($this->_password, $_data["password_hash"]))
            return $this->_setStatus($this->_onFailure(), false);

        return $this->_setStatus($this->_onSuccess($_data), true);
    }

    /***
     * @param array $_data
     *
     * @return string
     */
    public function _onSuccess(array $_data) : string {
        $user_db = $_data;

        $user = new UserInstance(
            $user_db["uid"],
            $user_db["username"],
            $user_db["email"],
            $user_db["perms"]
        );

        # - Session fixation : the id known before the login must not become an authenticated one
        Aether()->_session()->_get()->_regenerateId();

        Aether()->_session()->_get()->_setValue(
            UserFactory::SESSION_KEY, UserFactory::_toSession($user)
        );

        return "user successfullly logged in.";
    }

    /**
     * @return string
     */
    public function _onFailure() : string {
        return "user login failed.";
    }
}