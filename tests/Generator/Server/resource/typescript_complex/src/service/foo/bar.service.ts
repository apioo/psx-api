/**
 * bar.service was scaffolded by SDKgen, add your business logic to the methods.
 * A regeneration must not overwrite this file.
 * {@link https://sdkgen.app}
 */

import { Injectable, NotImplementedException } from '@nestjs/common';
import type { EntryCollection } from '../../dto/EntryCollection.js';
import type { EntryCreate } from '../../dto/EntryCreate.js';
import type { EntryMessage } from '../../dto/EntryMessage.js';

@Injectable()
export class FooBarService {
  /**
   * GET /foo
   *
   * Returns a collection
   */
  async get(): Promise<EntryCollection> {
    // @TODO implement business logic
    throw new NotImplementedException();
  }

  /**
   * POST /foo
   */
  async create(payload: EntryCreate): Promise<EntryMessage> {
    // @TODO implement business logic
    throw new NotImplementedException();
  }
}
