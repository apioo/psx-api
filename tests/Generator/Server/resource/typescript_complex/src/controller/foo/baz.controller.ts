/**
 * baz was scaffolded by SDKgen, add your business logic to the methods.
 * A regeneration must not overwrite this file.
 * {@link https://sdkgen.app}
 */

import { Controller, NotImplementedException } from '@nestjs/common';
import type { EntryCollection } from '../../dto/EntryCollection.js';
import type { EntryCreate } from '../../dto/EntryCreate.js';
import type { EntryMessage } from '../../dto/EntryMessage.js';
import { FooBazControllerBase } from './baz.controller.base.js';

@Controller()
export class FooBazController extends FooBazControllerBase {
  protected override async get(year: string): Promise<EntryCollection> {
    // @TODO implement business logic
    throw new NotImplementedException();
  }

  protected override async create(payload: EntryCreate): Promise<EntryMessage> {
    // @TODO implement business logic
    throw new NotImplementedException();
  }
}
