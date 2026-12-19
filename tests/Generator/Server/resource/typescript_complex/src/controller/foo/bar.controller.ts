/**
 * bar was scaffolded by SDKgen, add your business logic to the methods.
 * A regeneration must not overwrite this file.
 * {@link https://sdkgen.app}
 */

import { Controller, NotImplementedException } from '@nestjs/common';
import type { EntryCollection } from '../../dto/EntryCollection.js';
import type { EntryCreate } from '../../dto/EntryCreate.js';
import type { EntryMessage } from '../../dto/EntryMessage.js';
import { FooBarControllerBase } from './bar.controller.base.js';

@Controller()
export class FooBarController extends FooBarControllerBase {
  protected override async get(): Promise<EntryCollection> {
    // @TODO implement business logic
    throw new NotImplementedException();
  }

  protected override async create(payload: EntryCreate): Promise<EntryMessage> {
    // @TODO implement business logic
    throw new NotImplementedException();
  }
}
