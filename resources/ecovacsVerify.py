"""Vérification d'appareil Ecovacs (code 1013 « Please update to the latest version »).

Appelé par Jeedom (ajax) :
  ecovacsVerify.py --action send   --login X --password Y --country FR
  ecovacsVerify.py --action verify --login X --password Y --country FR --code 123456

Affiche une seule ligne JSON sur stdout :
  {"ok": true, ...} ou {"ok": false, "error": "..."}
Le device_id est le même que celui du démon (md5(login)[:16]) : c'est cet
identifiant qui est vérifié chez Ecovacs, il ne doit jamais changer.
"""
from __future__ import annotations

import argparse
import asyncio
import json
import sys

try:
    import aiohttp
    from deebot_client.authentication import Authenticator, create_rest_config
    from deebot_client.exceptions import DeviceVerificationRequiredError, InvalidVerificationCodeError
    from deebot_client.util import md5
except ImportError as exc:
    print(json.dumps({"ok": False, "error": f"Dépendances manquantes : {exc}"}))
    sys.exit(0)


async def run(args) -> dict:
    async with aiohttp.ClientSession() as session:
        rest_config = create_rest_config(
            session, device_id=md5(args.login)[:16], alpha_2_country=args.country.upper(),
        )
        auth = Authenticator(rest_config, args.login, md5(args.password))
        try:
            if args.action == "send":
                # D'abord une connexion normale : Ecovacs refuse d'envoyer un code
                # (erreur 0003) si l'appareil n'est pas en attente de vérification.
                try:
                    await auth.authenticate()
                except DeviceVerificationRequiredError:
                    await auth.request_device_verification_code()
                    return {"ok": True, "status": "code_sent"}
                acc = auth.account_credentials
                res = {"ok": True, "status": "not_required"}
                if acc is not None:
                    res.update(access_token=acc.access_token, user_id=acc.user_id)
                return res

            if not args.code.strip():
                return {"ok": False, "error": "Code vide"}
            await auth.verify_device(args.code)
            acc = auth.account_credentials
            if acc is None:
                return {"ok": False, "error": "Vérification acceptée mais aucun jeton reçu"}
            return {"ok": True, "access_token": acc.access_token, "user_id": acc.user_id}
        except InvalidVerificationCodeError:
            return {"ok": False, "error": "Code invalide ou expiré"}
        except Exception as exc:  # noqa: BLE001
            return {"ok": False, "error": f"{type(exc).__name__} : {exc}"}
        finally:
            try:
                await auth.teardown()
            except Exception:  # noqa: BLE001
                pass


def main() -> None:
    p = argparse.ArgumentParser()
    p.add_argument("--action", choices=["send", "verify"], required=True)
    p.add_argument("--login", required=True)
    p.add_argument("--password", required=True)
    p.add_argument("--country", default="FR")
    p.add_argument("--code", default="")
    args = p.parse_args()
    print(json.dumps(asyncio.run(run(args))))


if __name__ == "__main__":
    main()
