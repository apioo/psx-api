/**
 * baz.service was scaffolded by SDKgen, add your business logic to the methods.
 * A regeneration must not overwrite this file.
 * {@link https://sdkgen.app}
 */

import { Injectable, NotImplementedException } from '@nestjs/common';
import type { EntryCollection } from '../../dto/EntryCollection.js';
import type { EntryCreate } from '../../dto/EntryCreate.js';
import type { EntryMessage } from '../../dto/EntryMessage.js';

@Injectable()
export class FooBazService {
  /**
   * GET /bar/$year<[0-9]+>
   *
   * Returns a collection
   */
  async get(year: string): Promise<EntryCollection> {
    // @TODO implement business logic
    throw new NotImplementedException();
  }

  /**
   * POST /bar/$year<[0-9]+>
   */
  async create(payload: EntryCreate): Promise<EntryMessage> {
    // @TODO implement business logic
    throw new NotImplementedException();
  }
}
