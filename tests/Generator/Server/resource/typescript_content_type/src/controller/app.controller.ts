/**
 * app was scaffolded by SDKgen, add your business logic to the methods.
 * A regeneration must not overwrite this file.
 * {@link https://sdkgen.app}
 */

import { Controller, NotImplementedException } from '@nestjs/common';
import { AppControllerBase } from './app.controller.base.js';

@Controller()
export class AppController extends AppControllerBase {
  protected override async binary(body: Buffer): Promise<Buffer> {
    // @TODO implement business logic
    throw new NotImplementedException();
  }

  protected override async form(body: Record<string, string>): Promise<Record<string, string>> {
    // @TODO implement business logic
    throw new NotImplementedException();
  }

  protected override async json(body: unknown): Promise<unknown> {
    // @TODO implement business logic
    throw new NotImplementedException();
  }

  protected override async multipart(files: Express.Multer.File[], fields: Record<string, string>): Promise<FormData> {
    // @TODO implement business logic
    throw new NotImplementedException();
  }

  protected override async text(body: string): Promise<string> {
    // @TODO implement business logic
    throw new NotImplementedException();
  }

  protected override async xml(body: string): Promise<string> {
    // @TODO implement business logic
    throw new NotImplementedException();
  }
}
