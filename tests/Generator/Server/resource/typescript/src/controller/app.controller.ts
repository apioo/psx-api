/**
 * app was scaffolded by SDKgen, add your business logic to the methods.
 * A regeneration must not overwrite this file.
 * {@link https://sdkgen.app}
 */

import { Controller, NotImplementedException } from '@nestjs/common';
import type { Entry } from '../dto/Entry.js';
import type { EntryCollection } from '../dto/EntryCollection.js';
import type { EntryCreate } from '../dto/EntryCreate.js';
import type { EntryDelete } from '../dto/EntryDelete.js';
import type { EntryMessage } from '../dto/EntryMessage.js';
import type { EntryPatch } from '../dto/EntryPatch.js';
import type { EntryUpdate } from '../dto/EntryUpdate.js';
import { AppControllerBase } from './app.controller.base.js';

@Controller()
export class AppController extends AppControllerBase {
  protected override async get(
    name: string,
    type: string,
    startIndex: number | undefined,
    float: number | undefined,
    boolean: boolean | undefined,
    date: string | undefined,
    datetime: string | undefined,
    args: Entry,
  ): Promise<EntryCollection> {
    // @TODO implement business logic
    throw new NotImplementedException();
  }

  protected override async create(name: string, type: string, payload: EntryCreate): Promise<EntryMessage> {
    // @TODO implement business logic
    throw new NotImplementedException();
  }

  protected override async update(
    name: string,
    type: string,
    payload: Record<string, EntryUpdate>,
  ): Promise<Record<string, EntryMessage>> {
    // @TODO implement business logic
    throw new NotImplementedException();
  }

  protected override async delete(name: string, type: string, payload: EntryDelete): Promise<void> {
    // @TODO implement business logic
    throw new NotImplementedException();
  }

  protected override async patch(name: string, type: string, payload: Array<EntryPatch>): Promise<Array<EntryMessage>> {
    // @TODO implement business logic
    throw new NotImplementedException();
  }
}
