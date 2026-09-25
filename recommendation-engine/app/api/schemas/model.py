"""Pydantic schemas untuk endpoint model."""

from typing import Optional

from pydantic import BaseModel


class RetrainRequest(BaseModel):
    triggered_by: Optional[int] = None
